<?php
header('Content-Type: application/json; charset=utf-8');

$dataFile = __DIR__ . '/tasks.json';

function loadTasks($file) {
    if (!file_exists($file)) {
        return [];
    }
    $content = file_get_contents($file);
    return json_decode($content, true) ?: [];
}

function saveTasks($file, $tasks) {
    file_put_contents($file, json_encode($tasks, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function generateId() {
    return uniqid('task_', true);
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

$tasks = loadTasks($dataFile);

switch ($method) {
    case 'GET':
        echo json_encode(['success' => true, 'tasks' => array_values($tasks)]);
        break;

    case 'POST':
        $input = json_decode(file_get_contents('php://input'), true);

        if ($action === 'add') {
            if (empty($input['title'])) {
                echo json_encode(['success' => false, 'error' => 'タイトルは必須です']);
                exit;
            }
            $newTask = [
                'id' => generateId(),
                'title' => htmlspecialchars($input['title'], ENT_QUOTES, 'UTF-8'),
                'description' => htmlspecialchars($input['description'] ?? '', ENT_QUOTES, 'UTF-8'),
                'completed' => false,
                'priority' => $input['priority'] ?? 'medium',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            $tasks[$newTask['id']] = $newTask;
            saveTasks($dataFile, $tasks);
            echo json_encode(['success' => true, 'task' => $newTask]);
        }
        elseif ($action === 'update') {
            $id = $input['id'] ?? '';
            if (!isset($tasks[$id])) {
                echo json_encode(['success' => false, 'error' => 'タスクが見つかりません']);
                exit;
            }
            if (isset($input['title'])) {
                $tasks[$id]['title'] = htmlspecialchars($input['title'], ENT_QUOTES, 'UTF-8');
            }
            if (isset($input['description'])) {
                $tasks[$id]['description'] = htmlspecialchars($input['description'], ENT_QUOTES, 'UTF-8');
            }
            if (isset($input['completed'])) {
                $tasks[$id]['completed'] = (bool)$input['completed'];
            }
            if (isset($input['priority'])) {
                $tasks[$id]['priority'] = $input['priority'];
            }
            $tasks[$id]['updated_at'] = date('Y-m-d H:i:s');
            saveTasks($dataFile, $tasks);
            echo json_encode(['success' => true, 'task' => $tasks[$id]]);
        }
        elseif ($action === 'delete') {
            $id = $input['id'] ?? '';
            if (!isset($tasks[$id])) {
                echo json_encode(['success' => false, 'error' => 'タスクが見つかりません']);
                exit;
            }
            unset($tasks[$id]);
            saveTasks($dataFile, $tasks);
            echo json_encode(['success' => true]);
        }
        elseif ($action === 'toggle') {
            $id = $input['id'] ?? '';
            if (!isset($tasks[$id])) {
                echo json_encode(['success' => false, 'error' => 'タスクが見つかりません']);
                exit;
            }
            $tasks[$id]['completed'] = !$tasks[$id]['completed'];
            $tasks[$id]['updated_at'] = date('Y-m-d H:i:s');
            saveTasks($dataFile, $tasks);
            echo json_encode(['success' => true, 'task' => $tasks[$id]]);
        }
        else {
            echo json_encode(['success' => false, 'error' => '無効なアクションです']);
        }
        break;

    default:
        echo json_encode(['success' => false, 'error' => '許可されていないメソッドです']);
        break;
}
