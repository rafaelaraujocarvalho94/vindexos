<?php
require_once '../config.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// AGENDAR
if ($method === 'POST' && $action === 'agendar') {
    $data          = json_decode(file_get_contents('php://input'), true);
    $paciente_id   = $data['paciente_id'] ?? '';
    $paciente_nome = $data['paciente_nome'] ?? '';
    $paciente_cpf  = $data['paciente_cpf'] ?? '';
    $medico_id     = $data['medico_id'] ?? '';
    $medico_nome   = $data['medico_nome'] ?? '';
    $especialidade = $data['especialidade'] ?? '';
    $dia           = $data['dia'] ?? 0;
    $mes           = $data['mes'] ?? 0;
    $ano           = $data['ano'] ?? 0;
    $hora          = $data['hora'] ?? '';
    $data_consulta = "$ano-" . str_pad($mes+1,2,'0',STR_PAD_LEFT) . "-" . str_pad($dia,2,'0',STR_PAD_LEFT);

    $conn = conectar();

    // Verificar limite diário
    $limit = $conn->prepare("SELECT COUNT(*) as total FROM consultas WHERE medico_id = ? AND data_consulta = ? AND status != 'Cancelado'");
    $limit->bind_param("ss", $medico_id, $data_consulta);
    $limit->execute();
    $total = $limit->get_result()->fetch_assoc()['total'];
    if ($total >= 8) erro('Limite diário de 8 consultas atingido.');

    // Verificar conflito
    $conf = $conn->prepare("SELECT id FROM consultas WHERE medico_id = ? AND data_consulta = ? AND hora = ? AND status != 'Cancelado'");
    $conf->bind_param("sss", $medico_id, $data_consulta, $hora);
    $conf->execute();
    if ($conf->get_result()->num_rows > 0) erro('Horário já ocupado.');

    $id = uniqid('c', true);
    $stmt = $conn->prepare("INSERT INTO consultas (id, paciente_id, paciente_nome, paciente_cpf, medico_id, medico_nome, especialidade, dia, mes, ano, data_consulta, hora) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
    $stmt->bind_param("sssssssiiss s", $id, $paciente_id, $paciente_nome, $paciente_cpf, $medico_id, $medico_nome, $especialidade, $dia, $mes, $ano, $data_consulta, $hora);

    if ($stmt->execute()) {
        resposta(['sucesso' => true, 'mensagem' => 'Consulta agendada!']);
    } else {
        erro('Erro ao agendar: ' . $conn->error);
    }
}

// LISTAR POR PACIENTE
if ($method === 'GET' && $action === 'paciente') {
    $paciente_id = $_GET['id'] ?? '';
    $conn = conectar();
    $stmt = $conn->prepare("SELECT * FROM consultas WHERE paciente_id = ? ORDER BY data_consulta DESC, hora DESC");
    $stmt->bind_param("s", $paciente_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $lista = [];
    while ($row = $result->fetch_assoc()) $lista[] = $row;
    resposta($lista);
}

// LISTAR POR MÉDICO (hoje)
if ($method === 'GET' && $action === 'medico_hoje') {
    $medico_id = $_GET['id'] ?? '';
    $hoje      = date('Y-m-d');
    $conn      = conectar();
    $stmt      = $conn->prepare("SELECT * FROM consultas WHERE medico_id = ? AND data_consulta = ? ORDER BY hora ASC");
    $stmt->bind_param("ss", $medico_id, $hoje);
    $stmt->execute();
    $result = $stmt->get_result();
    $lista  = [];
    while ($row = $result->fetch_assoc()) $lista[] = $row;
    resposta($lista);
}

// LISTAR POR CPF DO PACIENTE
if ($method === 'GET' && $action === 'historico_cpf') {
    $cpf  = $_GET['cpf'] ?? '';
    $conn = conectar();
    $stmt = $conn->prepare("SELECT * FROM consultas WHERE paciente_cpf = ? ORDER BY data_consulta DESC");
    $stmt->bind_param("s", $cpf);
    $stmt->execute();
    $result = $stmt->get_result();
    $lista  = [];
    while ($row = $result->fetch_assoc()) $lista[] = $row;
    resposta($lista);
}

// HORÁRIOS OCUPADOS
if ($method === 'GET' && $action === 'horarios') {
    $medico_id     = $_GET['medico_id'] ?? '';
    $data_consulta = $_GET['data'] ?? '';
    $conn          = conectar();
    $stmt          = $conn->prepare("SELECT hora FROM consultas WHERE medico_id = ? AND data_consulta = ? AND status != 'Cancelado'");
    $stmt->bind_param("ss", $medico_id, $data_consulta);
    $stmt->execute();
    $result  = $stmt->get_result();
    $horarios = [];
    while ($row = $result->fetch_assoc()) $horarios[] = $row['hora'];
    resposta($horarios);
}

// CANCELAR
if ($method === 'POST' && $action === 'cancelar') {
    $data = json_decode(file_get_contents('php://input'), true);
    $id   = $data['id'] ?? '';
    $conn = conectar();

    $check = $conn->prepare("SELECT status FROM consultas WHERE id = ?");
    $check->bind_param("s", $id);
    $check->execute();
    $row = $check->get_result()->fetch_assoc();
    if (!$row || $row['status'] !== 'Agendado') erro('Esta consulta não pode ser cancelada.');

    $stmt = $conn->prepare("UPDATE consultas SET status = 'Cancelado' WHERE id = ?");
    $stmt->bind_param("s", $id);
    if ($stmt->execute()) {
        resposta(['sucesso' => true, 'mensagem' => 'Consulta cancelada.']);
    } else {
        erro('Erro ao cancelar.');
    }
}

// INICIAR ATENDIMENTO
if ($method === 'POST' && $action === 'iniciar') {
    $data = json_decode(file_get_contents('php://input'), true);
    $id   = $data['id'] ?? '';
    $conn = conectar();

    $check = $conn->prepare("SELECT status FROM consultas WHERE id = ?");
    $check->bind_param("s", $id);
    $check->execute();
    $row = $check->get_result()->fetch_assoc();
    if (!$row || $row['status'] !== 'Agendado') erro('Não é possível iniciar esta consulta.');

    $stmt = $conn->prepare("UPDATE consultas SET status = 'Em Atendimento' WHERE id = ?");
    $stmt->bind_param("s", $id);
    if ($stmt->execute()) {
        resposta(['sucesso' => true, 'mensagem' => 'Atendimento iniciado.']);
    } else {
        erro('Erro ao iniciar atendimento.');
    }
}

// MARCAR AUSENTE
if ($method === 'POST' && $action === 'ausente') {
    $data = json_decode(file_get_contents('php://input'), true);
    $id   = $data['id'] ?? '';
    $conn = conectar();
    $stmt = $conn->prepare("UPDATE consultas SET status = 'Ausente' WHERE id = ? AND status = 'Agendado'");
    $stmt->bind_param("s", $id);
    if ($stmt->execute()) {
        resposta(['sucesso' => true, 'mensagem' => 'Paciente marcado como ausente.']);
    } else {
        erro('Erro ao marcar ausência.');
    }
}

// SALVAR OBSERVAÇÕES
if ($method === 'POST' && $action === 'observacoes') {
    $data        = json_decode(file_get_contents('php://input'), true);
    $id          = $data['id'] ?? '';
    $observacoes = $data['observacoes'] ?? '';
    $conn        = conectar();
    $stmt        = $conn->prepare("UPDATE consultas SET observacoes = ? WHERE id = ?");
    $stmt->bind_param("ss", $observacoes, $id);
    if ($stmt->execute()) {
        resposta(['sucesso' => true, 'mensagem' => 'Observações salvas.']);
    } else {
        erro('Erro ao salvar observações.');
    }
}

// FINALIZAR
if ($method === 'POST' && $action === 'finalizar') {
    $data        = json_decode(file_get_contents('php://input'), true);
    $id          = $data['id'] ?? '';
    $observacoes = $data['observacoes'] ?? '';
    $conn        = conectar();

    $check = $conn->prepare("SELECT status FROM consultas WHERE id = ?");
    $check->bind_param("s", $id);
    $check->execute();
    $row = $check->get_result()->fetch_assoc();
    if (!$row || $row['status'] === 'Finalizado') erro('Consulta já finalizada.');

    $stmt = $conn->prepare("UPDATE consultas SET status = 'Finalizado', observacoes = ? WHERE id = ?");
    $stmt->bind_param("ss", $observacoes, $id);
    if ($stmt->execute()) {
        resposta(['sucesso' => true, 'mensagem' => 'Consulta finalizada!']);
    } else {
        erro('Erro ao finalizar.');
    }
}

// BUSCAR POR ID
if ($method === 'GET' && $action === 'buscar') {
    $id   = $_GET['id'] ?? '';
    $conn = conectar();
    $stmt = $conn->prepare("SELECT c.*, d.id as doc_id, d.nome as doc_nome, d.dados as doc_dados FROM consultas c LEFT JOIN documentos d ON d.consulta_id = c.id WHERE c.id = ?");
    $stmt->bind_param("s", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $consulta = null;
    $docs = [];
    while ($row = $result->fetch_assoc()) {
        if (!$consulta) {
            $consulta = $row;
            $consulta['documentos'] = [];
        }
        if ($row['doc_id']) {
            $docs[] = ['id' => $row['doc_id'], 'nome' => $row['doc_nome'], 'dados' => $row['doc_dados']];
        }
    }
    if ($consulta) {
        $consulta['documentos'] = $docs;
        unset($consulta['doc_id'], $consulta['doc_nome'], $consulta['doc_dados']);
        resposta($consulta);
    } else {
        erro('Consulta não encontrada.', 404);
    }
}
?>
