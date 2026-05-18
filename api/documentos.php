<?php
require_once '../config.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// ANEXAR DOCUMENTO
if ($method === 'POST' && $action === 'anexar') {
    $data        = json_decode(file_get_contents('php://input'), true);
    $consulta_id = $data['consulta_id'] ?? '';
    $nome        = $data['nome'] ?? '';
    $dados       = $data['dados'] ?? '';

    if (!$consulta_id || !$nome || !$dados) erro('Dados incompletos.');

    $conn = conectar();
    $id   = uniqid('d', true);
    $stmt = $conn->prepare("INSERT INTO documentos (id, consulta_id, nome, dados) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $id, $consulta_id, $nome, $dados);

    if ($stmt->execute()) {
        resposta(['sucesso' => true, 'mensagem' => 'Documento anexado!', 'id' => $id]);
    } else {
        erro('Erro ao anexar documento.');
    }
}

// LISTAR POR CONSULTA
if ($method === 'GET' && $action === 'listar') {
    $consulta_id = $_GET['consulta_id'] ?? '';
    $conn        = conectar();
    $stmt        = $conn->prepare("SELECT id, nome, dados, criado_em FROM documentos WHERE consulta_id = ?");
    $stmt->bind_param("s", $consulta_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $lista  = [];
    while ($row = $result->fetch_assoc()) $lista[] = $row;
    resposta($lista);
}

// EXCLUIR DOCUMENTO
if ($method === 'POST' && $action === 'excluir') {
    $data = json_decode(file_get_contents('php://input'), true);
    $id   = $data['id'] ?? '';
    $conn = conectar();
    $stmt = $conn->prepare("DELETE FROM documentos WHERE id = ?");
    $stmt->bind_param("s", $id);

    if ($stmt->execute()) {
        resposta(['sucesso' => true, 'mensagem' => 'Documento excluído.']);
    } else {
        erro('Erro ao excluir documento.');
    }
}
?>
