<?php
require_once '../config.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// LISTAR TODOS
if ($method === 'GET' && $action === 'listar') {
    $conn = conectar();
    $result = $conn->query("SELECT id, nome, username, perfil, cpf, crm, especialidade, agenda, excecoes FROM usuarios");
    $usuarios = [];
    while ($row = $result->fetch_assoc()) {
        if ($row['agenda']) {
            $row['agenda'] = array_map('intval', explode(',', $row['agenda']));
        } else {
            $row['agenda'] = [];
        }
        $row['excecoes'] = $row['excecoes'] ? explode(',', $row['excecoes']) : [];
        $usuarios[] = $row;
    }
    resposta($usuarios);
}

// CADASTRAR (admin)
if ($method === 'POST' && $action === 'cadastrar') {
    $data         = json_decode(file_get_contents('php://input'), true);
    $nome         = $data['nome'] ?? '';
    $username     = $data['username'] ?? '';
    $perfil       = $data['perfil'] ?? '';
    $senha        = md5('Vindex@123');
    $cpf          = $data['cpf'] ?? null;
    $crm          = $data['crm'] ?? null;
    $especialidade= $data['especialidade'] ?? null;
    $agenda       = $data['agenda'] ?? '1,2,3,4,5';

    if (!$nome || !$username || !$perfil) erro('Preencha todos os campos.');

    $conn = conectar();
    $check = $conn->prepare("SELECT id FROM usuarios WHERE username = ?");
    $check->bind_param("s", $username);
    $check->execute();
    if ($check->get_result()->num_rows > 0) erro('Usuário já existe.');

    $id = uniqid('u', true);
    $stmt = $conn->prepare("INSERT INTO usuarios (id, nome, username, senha, perfil, cpf, crm, especialidade, agenda) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssssss", $id, $nome, $username, $senha, $perfil, $cpf, $crm, $especialidade, $agenda);

    if ($stmt->execute()) {
        resposta(['sucesso' => true, 'mensagem' => 'Usuário cadastrado!']);
    } else {
        erro('Erro ao cadastrar usuário.');
    }
}

// CADASTRAR PACIENTE (recepção)
if ($method === 'POST' && $action === 'cadastrar_paciente') {
    $data     = json_decode(file_get_contents('php://input'), true);
    $nome     = $data['nome'] ?? '';
    $username = $data['username'] ?? '';
    $cpf      = $data['cpf'] ?? '';
    $senha    = md5('Vindex@123');

    if (!preg_match('/^\d{11}$/', $cpf)) erro('CPF inválido.');

    $conn = conectar();
    $check = $conn->prepare("SELECT id FROM usuarios WHERE cpf = ? OR username = ?");
    $check->bind_param("ss", $cpf, $username);
    $check->execute();
    if ($check->get_result()->num_rows > 0) erro('CPF ou usuário já cadastrado.');

    $id = uniqid('u', true);
    $stmt = $conn->prepare("INSERT INTO usuarios (id, nome, username, senha, perfil, cpf) VALUES (?, ?, ?, ?, 'paciente', ?)");
    $stmt->bind_param("sssss", $id, $nome, $username, $senha, $cpf);

    if ($stmt->execute()) {
        resposta(['sucesso' => true, 'mensagem' => 'Paciente cadastrado!']);
    } else {
        erro('Erro ao cadastrar paciente.');
    }
}

// EDITAR
if ($method === 'POST' && $action === 'editar') {
    $data         = json_decode(file_get_contents('php://input'), true);
    $id           = $data['id'] ?? '';
    $nome         = $data['nome'] ?? '';
    $username     = $data['username'] ?? '';
    $crm          = $data['crm'] ?? null;
    $especialidade= $data['especialidade'] ?? null;
    $cpf          = $data['cpf'] ?? null;

    $conn = conectar();
    $stmt = $conn->prepare("UPDATE usuarios SET nome=?, username=?, crm=?, especialidade=?, cpf=? WHERE id=?");
    $stmt->bind_param("ssssss", $nome, $username, $crm, $especialidade, $cpf, $id);

    if ($stmt->execute()) {
        resposta(['sucesso' => true, 'mensagem' => 'Dados atualizados!']);
    } else {
        erro('Erro ao editar usuário.');
    }
}

// RESETAR SENHA
if ($method === 'POST' && $action === 'resetar_senha') {
    $data  = json_decode(file_get_contents('php://input'), true);
    $id    = $data['id'] ?? '';
    $senha = md5('Vindex@123');

    $conn = conectar();
    $stmt = $conn->prepare("UPDATE usuarios SET senha = ? WHERE id = ?");
    $stmt->bind_param("ss", $senha, $id);

    if ($stmt->execute()) {
        resposta(['sucesso' => true, 'mensagem' => 'Senha resetada para Vindex@123']);
    } else {
        erro('Erro ao resetar senha.');
    }
}

// EXCLUIR
if ($method === 'POST' && $action === 'excluir') {
    $data = json_decode(file_get_contents('php://input'), true);
    $id   = $data['id'] ?? '';

    $conn = conectar();
    $stmt = $conn->prepare("DELETE FROM usuarios WHERE id = ?");
    $stmt->bind_param("s", $id);

    if ($stmt->execute()) {
        resposta(['sucesso' => true, 'mensagem' => 'Usuário excluído!']);
    } else {
        erro('Erro ao excluir usuário.');
    }
}

// BUSCAR POR CPF
if ($method === 'GET' && $action === 'buscar_cpf') {
    $cpf  = $_GET['cpf'] ?? '';
    $conn = conectar();
    $stmt = $conn->prepare("SELECT id, nome, username, perfil, cpf FROM usuarios WHERE cpf = ? AND perfil = 'paciente'");
    $stmt->bind_param("s", $cpf);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        resposta($row);
    } else {
        erro('Paciente não encontrado.', 404);
    }
}

// ATUALIZAR AGENDA
if ($method === 'POST' && $action === 'agenda') {
    $data   = json_decode(file_get_contents('php://input'), true);
    $id     = $data['id'] ?? '';
    $agenda = implode(',', $data['agenda'] ?? []);

    $conn = conectar();
    $stmt = $conn->prepare("UPDATE usuarios SET agenda = ? WHERE id = ?");
    $stmt->bind_param("ss", $agenda, $id);

    if ($stmt->execute()) {
        resposta(['sucesso' => true, 'mensagem' => 'Agenda atualizada!']);
    } else {
        erro('Erro ao atualizar agenda.');
    }
}

// BLOQUEAR DATA
if ($method === 'POST' && $action === 'bloquear_data') {
    $data     = json_decode(file_get_contents('php://input'), true);
    $id       = $data['id'] ?? '';
    $dataBloc = $data['data'] ?? '';

    $conn = conectar();
    $row  = $conn->query("SELECT excecoes FROM usuarios WHERE id = '$id'")->fetch_assoc();
    $exc  = $row['excecoes'] ? explode(',', $row['excecoes']) : [];

    if (!in_array($dataBloc, $exc)) {
        $exc[] = $dataBloc;
    }

    $novas = implode(',', $exc);
    $stmt  = $conn->prepare("UPDATE usuarios SET excecoes = ? WHERE id = ?");
    $stmt->bind_param("ss", $novas, $id);

    // Cancelar consultas do dia
    $stmt2 = $conn->prepare("UPDATE consultas SET status = 'Cancelado' WHERE medico_id = ? AND data_consulta = ? AND status = 'Agendado'");
    $stmt2->bind_param("ss", $id, $dataBloc);
    $stmt2->execute();
    $canceladas = $stmt2->affected_rows;

    if ($stmt->execute()) {
        resposta(['sucesso' => true, 'mensagem' => "Data bloqueada. $canceladas consulta(s) cancelada(s)."]);
    } else {
        erro('Erro ao bloquear data.');
    }
}
?>
