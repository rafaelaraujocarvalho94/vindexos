<?php
require_once '../config.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'POST' && $action === 'login') {
    $data = json_decode(file_get_contents('php://input'), true);
    $username = $data['username'] ?? '';
    $senha = md5($data['senha'] ?? '');

    $conn = conectar();
    $stmt = $conn->prepare("SELECT id, nome, username, perfil, cpf, crm, especialidade, agenda, excecoes FROM usuarios WHERE username = ? AND senha = ?");
    $stmt->bind_param("ss", $username, $senha);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        if ($row['agenda']) {
            $row['agenda'] = array_map('intval', explode(',', $row['agenda']));
        }
        if ($row['excecoes']) {
            $row['excecoes'] = explode(',', $row['excecoes']);
        } else {
            $row['excecoes'] = [];
        }
        resposta(['sucesso' => true, 'usuario' => $row]);
    } else {
        erro('Usuário ou senha inválidos.', 401);
    }
}

if ($method === 'POST' && $action === 'cadastrar') {
    $data = json_decode(file_get_contents('php://input'), true);
    $nome     = $data['nome'] ?? '';
    $username = $data['username'] ?? '';
    $senha    = md5($data['senha'] ?? '');
    $cpf      = $data['cpf'] ?? '';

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
        resposta(['sucesso' => true, 'mensagem' => 'Cadastro realizado com sucesso!']);
    } else {
        erro('Erro ao cadastrar.');
    }
}

if ($method === 'POST' && $action === 'alterar_senha') {
    $data     = json_decode(file_get_contents('php://input'), true);
    $id       = $data['id'] ?? '';
    $atual    = md5($data['senha_atual'] ?? '');
    $nova     = md5($data['nova_senha'] ?? '');

    $conn = conectar();
    $check = $conn->prepare("SELECT id FROM usuarios WHERE id = ? AND senha = ?");
    $check->bind_param("ss", $id, $atual);
    $check->execute();
    if ($check->get_result()->num_rows === 0) erro('Senha atual incorreta.');

    $stmt = $conn->prepare("UPDATE usuarios SET senha = ? WHERE id = ?");
    $stmt->bind_param("ss", $nova, $id);
    if ($stmt->execute()) {
        resposta(['sucesso' => true, 'mensagem' => 'Senha alterada com sucesso!']);
    } else {
        erro('Erro ao alterar senha.');
    }
}
?>
