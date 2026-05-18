<?php
require_once '../config.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// LISTAR MÉDICOS DISPONÍVEIS POR DIA
if ($method === 'GET' && $action === 'disponiveis') {
    $data_consulta = $_GET['data'] ?? '';
    $dia_semana    = $_GET['dia_semana'] ?? '';

    $conn   = conectar();
    $result = $conn->query("SELECT id, nome, especialidade, crm, agenda, excecoes FROM usuarios WHERE perfil = 'medico'");

    $disponiveis = [];
    while ($row = $result->fetch_assoc()) {
        $agenda   = $row['agenda'] ? array_map('intval', explode(',', $row['agenda'])) : [];
        $excecoes = $row['excecoes'] ? explode(',', $row['excecoes']) : [];

        if (in_array((int)$dia_semana, $agenda) && !in_array($data_consulta, $excecoes)) {
            // Verificar se ainda tem vagas
            $stmt = $conn->prepare("SELECT COUNT(*) as total FROM consultas WHERE medico_id = ? AND data_consulta = ? AND status != 'Cancelado'");
            $stmt->bind_param("ss", $row['id'], $data_consulta);
            $stmt->execute();
            $total = $stmt->get_result()->fetch_assoc()['total'];

            if ($total < 8) {
                unset($row['agenda'], $row['excecoes']);
                $row['vagas'] = 8 - $total;
                $disponiveis[] = $row;
            }
        }
    }
    resposta($disponiveis);
}

// LISTAR TODOS OS MÉDICOS
if ($method === 'GET' && $action === 'listar') {
    $conn   = conectar();
    $result = $conn->query("SELECT id, nome, especialidade, crm, agenda, excecoes FROM usuarios WHERE perfil = 'medico'");
    $lista  = [];
    while ($row = $result->fetch_assoc()) {
        $row['agenda']   = $row['agenda'] ? array_map('intval', explode(',', $row['agenda'])) : [];
        $row['excecoes'] = $row['excecoes'] ? explode(',', $row['excecoes']) : [];
        $lista[] = $row;
    }
    resposta($lista);
}

// DIAS DISPONÍVEIS NO MÊS
if ($method === 'GET' && $action === 'dias_mes') {
    $mes = (int)($_GET['mes'] ?? 0);
    $ano = (int)($_GET['ano'] ?? date('Y'));

    $conn   = conectar();
    $result = $conn->query("SELECT agenda, excecoes FROM usuarios WHERE perfil = 'medico'");
    $medicos = [];
    while ($row = $result->fetch_assoc()) {
        $medicos[] = [
            'agenda'   => $row['agenda'] ? array_map('intval', explode(',', $row['agenda'])) : [],
            'excecoes' => $row['excecoes'] ? explode(',', $row['excecoes']) : [],
        ];
    }

    $total_dias = cal_days_in_month(CAL_GREGORIAN, $mes + 1, $ano);
    $dias_disponiveis = [];

    for ($d = 1; $d <= $total_dias; $d++) {
        $data_str   = "$ano-" . str_pad($mes+1,2,'0',STR_PAD_LEFT) . "-" . str_pad($d,2,'0',STR_PAD_LEFT);
        $dia_semana = (int)date('w', strtotime($data_str));

        foreach ($medicos as $m) {
            if (in_array($dia_semana, $m['agenda']) && !in_array($data_str, $m['excecoes'])) {
                $dias_disponiveis[] = $d;
                break;
            }
        }
    }
    resposta($dias_disponiveis);
}
?>
