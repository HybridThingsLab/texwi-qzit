<?php

  $rid = (int)($_GET['rid'] ?? 0);
  $anchor = '';

/* ========================================================================= */
/* POST DATA
============================================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

/* ------------------------------------------------------------------------- */
   $action = $_POST['action'] ?? '';
/* ------------------------------------------------------------------------- */
   switch ($action) {

    /* ADD NODE
    ------------------------------------------------------------------- */
    case 'add_node':

        if (!empty($_POST['node'])) {

            [$type, $id] = explode(':', $_POST['node']);
            if ($type === 'question') {
                $id = (int)$id;
            }

            $query = $db->prepare("
                SELECT COALESCE(MAX(position),0)+1
                FROM nodes_route
                WHERE routeID = ?
            ");
            $query->execute([$rid]);

            $position = $query->fetchColumn();

            $insert = $db->prepare("
                INSERT INTO nodes_route
                (routeID,isType,isID,position)
                VALUES (?,?,?,?)
            ");
            $insert->execute([
                $rid,
                $type,
                $id,
                $position
            ]);
        }
        $newNID = $db->lastInsertId();
        $displayText = $id;
        if ($type === 'question') {
            $query = $db->prepare("
                SELECT question
                FROM questions
                WHERE QID = ?
            ");
            $query->execute([$id]);
            $displayText = $query->fetchColumn();
        }

        // AJAX RESPONSE
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
            $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest'
        ) { header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'nid' => $newNID,
                'type' => $type,
                'id' => $id,
                'text' => $displayText
            ]);
            exit;
        }
        break;

    /* DELETE NODE
    ------------------------------------------------------------------- */
    case 'delete_node':

        $nid = (int)$_POST['nid'];
        $delete = $db->prepare("
            DELETE FROM nodes_route
            WHERE NID = ?
        ");
        $delete->execute([$nid]);

        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
            $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest'
        ) { header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'nid' => $nid
            ]);
            exit;
        }
        break;

    /* MOVE UP
    ------------------------------------------------------------------- */
    case 'move_up':

        $nid = (int)$_POST['nid'];
        $query = $db->prepare("
            SELECT *
            FROM nodes_route
            WHERE NID = ?
        ");
        $query->execute([$nid]);
        $node = $query->fetch(PDO::FETCH_ASSOC);

        if ($node) {

            $query = $db->prepare("
                SELECT *
                FROM nodes_route
                WHERE routeID = ?
                  AND position < ?
                ORDER BY position DESC
                LIMIT 1
            ");
            $query->execute([
                $rid,
                $node['position']
            ]);
            $other = $query->fetch(PDO::FETCH_ASSOC);

            if ($other) {

                $update = $db->prepare("
                    UPDATE nodes_route
                    SET position = ?
                    WHERE NID = ?
                ");
                $update->execute([
                    $other['position'],
                    $node['NID']
                ]);
                $update->execute([
                    $node['position'],
                    $other['NID']
                ]);
            }
        }
        break;

    /* MOVE DOWN
    ------------------------------------------------------------------- */
    case 'move_down':

        $nid = (int)$_POST['nid'];
        $query = $db->prepare("
            SELECT *
            FROM nodes_route
            WHERE NID = ?
        ");
        $query->execute([$nid]);
        $node = $query->fetch(PDO::FETCH_ASSOC);

        if ($node) {

            $query = $db->prepare("
                SELECT *
                FROM nodes_route
                WHERE routeID = ?
                  AND position > ?
                ORDER BY position ASC
                LIMIT 1
            ");
            $query->execute([
                $rid,
                $node['position']
            ]);
            $other = $query->fetch(PDO::FETCH_ASSOC);

            if ($other) {

                $update = $db->prepare("
                    UPDATE nodes_route
                    SET position = ?
                    WHERE NID = ?
                ");
                $update->execute([
                    $other['position'],
                    $node['NID']
                ]);
                $update->execute([
                    $node['position'],
                    $other['NID']
                ]);
            }
        }
        break;

    /* SAVE AFTER SORT
    ------------------------------------------------------------------- */
    case 'sort_nodes':

        $order = $_POST['order'] ?? [];
        if (is_array($order)) {

            $update = $db->prepare("
                UPDATE nodes_route
                SET position = ?
                WHERE NID = ?
                  AND routeID = ?
            ");
            $position = 1;
            foreach ($order as $nodeID) {
                $nid = (int)str_replace('node-', '', $nodeID);
                $update->execute([
                    $position++,
                    $nid,
                    $rid
                ]);
            }
        }
        exit;

    /* SAVE/CREATE ROUTE
    ------------------------------------------------------------------- */
    case 'save_route':

        $anchor = '#routeinfo';
        $routeName = trim($_POST['routeName']);
        $shareCode = strtolower(trim($_POST['shareCode']));
        if (!preg_match('/^[a-z0-9_-]+$/', $shareCode)) {
           $_SESSION['message'] = 'Der ShareCode enthält ungültige Zeichen.';
           break;
        }

        try {
           $query = $db->prepare("
               UPDATE routes
               SET
                   routeName = ?,
                   shareCode = ?
               WHERE RID = ?
           ");
           $query->execute([
               $routeName,
               $shareCode,
               $rid
           ]);
            //$_SESSION['message'] = 'Route gespeichert.';
            $_SESSION['message'] = '';

        } catch (PDOException $e) {

           if ($e->errorInfo[1] == 1062) {
               $_SESSION['message'] = 'Dieser ShareCode wird bereits verwendet.';
           } else {
               throw $e;
           }
        }
        break;

    /* --------------------------------------------------------------- */
   }
/* ------------------------------------------------------------------------- */
   /* NORMALIZE POSITIONS
   ------------------------------------------------------------------- */
   $query = $db->prepare("
       SELECT NID
       FROM nodes_route
       WHERE routeID = ?
       ORDER BY position
   ");
   $query->execute([$rid]);
   $nodes = $query->fetchAll(PDO::FETCH_ASSOC);
   $update = $db->prepare("
       UPDATE nodes_route
       SET position = ?
       WHERE NID = ?
   ");

   $position = 1;
   foreach ($nodes as $node) {
       $update->execute([
           $position++,
           $node['NID']
       ]);
   }
/* ------------------------------------------------------------------------- */
    /* UPDATE ENDSHEET
    ------------------------------------------------------------------- */
    // SET ANCHOR TO JUMP ENDSHEET (EDITOR)
    if (isset($_POST['existing_endsheet_id']) ||
        isset($_POST['create_endsheet']) ||
        isset($_POST['endsheet_id'], $_POST['endsheet_text']) ) {
        $anchor = "#endsheet";
    }
    // CONNECT EXISTING ENDSHEET
    if (isset($_POST['existing_endsheet_id'])) {

        $eid = (int)($_POST['existing_endsheet_id'] ?? 0);
        if ($eid > 0) {
            $db->prepare("
                DELETE FROM route_endsheet
                WHERE routeID = ?
            ")->execute([$rid]);
            $db->prepare("
                INSERT INTO route_endsheet
                (routeID, endsheetID)
                VALUES (?, ?)
            ")->execute([$rid, $eid]);
        }
    }
    // CREATE NEW ENDSHEET
    if (isset($_POST['create_endsheet'])) {
        $db->prepare("
            INSERT INTO endsheets (endsheet)
            VALUES (?)
        ")->execute(['']);
        $newEid = $db->lastInsertId();
        $db->prepare("
            DELETE FROM route_endsheet
            WHERE routeID = ?
        ")->execute([$rid]);

        $db->prepare("
		INSERT INTO route_endsheet
            (routeID, endsheetID)
            VALUES (?, ?)
        ")->execute([$rid, $newEid]);
    }
    // UPDATE ENDSHEET CONTENT
    if (isset($_POST['endsheet_id'], $_POST['endsheet_text'])) {

        $eid  = (int)$_POST['endsheet_id'];
        $text = trim($_POST['endsheet_text']);

        if ($text === '-') {
            // UNLINK THE ENDSHEET FROM ALL ROUTES
            // AND DELETE IT
            $db->prepare("
                DELETE FROM route_endsheet
                WHERE endsheetID = ?
            ")->execute([
                $eid
            ]);
            $db->prepare("
                DELETE FROM endsheets
                WHERE EID = ?
            ")->execute([
                $eid
            ]);
        } elseif ($text === '') {

            // UNLINK THE ENDSHEET FROM THIS ROUTE
            $db->prepare("
                DELETE FROM route_endsheet
                WHERE routeID = ?
                  AND endsheetID = ?
            ")->execute([
                $rid,
                $eid
            ]);
        } else {
            // UPDATE THE FACTSHEET
            $db->prepare("
                UPDATE endsheets
                SET endsheet = ?
                WHERE EID = ?
            ")->execute([
                $text,
                $eid
            ]);
        }
    }
    // CLEAN-UP: DELETE EMPTY ENDSHEETS (+ REFERENCES)
    $db->prepare("
        DELETE FROM endsheets
        WHERE TRIM(COALESCE(endsheet, '')) IN ('', '-')
          AND NOT EXISTS (
              SELECT 1
              FROM route_endsheet re
              WHERE re.endsheetID = endsheets.EID
          )
    ")->execute();
/* ------------------------------------------------------------------------- */
   /* UPDATE (= GO TO) EDIT PAGE
   ------------------------------------------------------------------- */
   header("Location: /cms/r/".$rid."$anchor");
   exit;
}

/* ========================================================================= */
/* GET DATA
============================================================================ */

/* GET QUESTIONS
---------------------------------------------------------------------------- */
$queryQuestions = $db->prepare("
    SELECT
        q.QID,
        q.question,
        GROUP_CONCAT(DISTINCT qt.topicID) AS topicIDs
    FROM questions q
    LEFT JOIN question_topic qt
        ON qt.questionID = q.QID
    GROUP BY q.QID, q.question
    ORDER BY q.question
");
$queryQuestions->execute();
$allQuestions = $queryQuestions->fetchAll(PDO::FETCH_ASSOC);

/* GET ALL TOPICS
---------------------------------------------------------------------------- */
$query = $db->prepare("
    SELECT TID, topic
    FROM topics
    ORDER BY topic
");
$query->execute();
$allTopics = $query->fetchAll(PDO::FETCH_ASSOC);

/* GET TOPICS FOR ROUTE
---------------------------------------------------------------------------- */
$query = $db->prepare("
    SELECT DISTINCT qt.topicID
    FROM nodes_route nr
    JOIN question_topic qt
        ON qt.questionID = nr.isID
    WHERE nr.routeID = ?
      AND nr.isType = 'question'
");
$query->execute([$rid]);
$routeTopicIDs = array_map(
    'strval',
    $query->fetchAll(PDO::FETCH_COLUMN)
);

/* GET ENDSHEETS
---------------------------------------------------------------------------- */
$queryEndsheet = $db->prepare("
    SELECT e.EID, e.endsheet
    FROM route_endsheet re
    JOIN endsheets e ON e.EID = re.endsheetID
    WHERE re.routeID = ?
    LIMIT 1
");
$queryEndsheet->execute([$rid]);
$endsheet = $queryEndsheet->fetch();
$currentEndsheetId = $endsheet['EID'] ?? 0;

$queryAllEndsheets = $db->prepare("
    SELECT e.EID, e.endsheet
    FROM endsheets e
    WHERE e.EID NOT IN (
        SELECT endsheetID
        FROM route_endsheet
        WHERE routeID = ?
    )
    ORDER BY e.EID
");
$queryAllEndsheets->execute([$rid]);
$allEndsheets = $queryAllEndsheets->fetchAll();

/* GET STANDALONE NODES
---------------------------------------------------------------------------- */
$standaloneDir = $_SERVER['DOCUMENT_ROOT'] . '/standalone';
$standalone = [];
if (is_dir($standaloneDir)) {
    foreach (scandir($standaloneDir) as $file) {
        if ($file === '.' || $file === '..') {
            continue;
        }
        $path = $standaloneDir . '/' . $file;
        if (is_file($path) &&
            strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'html') {
          $standalone[] = $file;
        }
    }
}

/* GET ROUTE INFO
---------------------------------------------------------------------------- */
$routeInfo = [
    'routeName' => '',
    'shareCode' => ''
];
$routeExists = false;
if ($rid > 0) {
    $query = $db->prepare("
        SELECT routeName, shareCode
        FROM routes
        WHERE RID = ?
    ");
    $query->execute([$rid]);
    if ($routeInfo = $query->fetch(PDO::FETCH_ASSOC)) {
        $routeExists = true;
    }
}

/* LOAD EXISTING NODES
---------------------------------------------------------------------------- */
$query = $db->prepare("
    SELECT
        nr.*,
        q.question
    FROM nodes_route nr
    LEFT JOIN questions q
        ON nr.isType='question'
       AND nr.isID=q.QID
    WHERE nr.routeID=?
    ORDER BY nr.position
");
$query->execute([$rid]);
$route = $query->fetchAll(PDO::FETCH_ASSOC);

/* ========================================================================= */

?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/assets/css/base.css" />
    <link rel="stylesheet" href="/assets/css/cms.css" />
    <link rel="stylesheet" type="text/css" href="/assets/vendor/pell.min.css">
<script src="/assets/vendor/sortable.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {

    let saving = false;
    const sortable = new Sortable(route, {
        animation: 150,
        dataIdAttr: 'id',
        onEnd() {
            if (saving) return;
            saving = true;
            const formData = new FormData();
            formData.append('action', 'sort_nodes');
            sortable.toArray().forEach(function(id) {
                formData.append('order[]', id);
            });
            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Save failed');
                }
            })
            .catch(error => {
                alert('Could not save order.');
            })
            .finally(() => {
                saving = false;
            });
        }
    });

    const addForm = document.getElementById('addNodeForm');
    if (!addForm) { return; }
    addForm.addEventListener('submit', function (event) {
        event.preventDefault();
        const formData = new FormData(addForm);
        formData.append('action', 'add_node');
        fetch(window.location.href, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                addNodeToRoute(data);
                // RESET DROPDOWN
                addForm.reset();
                updateRequiredTopics();
            } else {
                alert('Could not add node.');
            }
        })
        .catch(error => {
            console.error(error);
            alert('Could not add node.');
        });
    });

    topicCheckboxes = document.querySelectorAll('.topic-filter');
    questionSelect = document.querySelector(
        '#addNodeForm select[name="node"]'
    );
    topicCheckboxes.forEach(cb => {
        cb.addEventListener('change', filterQuestions);
    });
    updateRequiredTopics();

    document.getElementById('route')
            .addEventListener('submit', function (event) {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }
        const submitter = event.submitter;
        if (!submitter || submitter.value !== 'delete_node') {
            return;
        }
        event.preventDefault();
        const formData = new FormData(form);
        formData.append('action', 'delete_node');
        fetch(window.location.href, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                form.closest('li').remove();
                updateRequiredTopics();
            }
        })
        .catch(console.error);
    });

    document.documentElement.classList.add('js');
});

function addNodeToRoute(data) {
    const route = document.getElementById('route');
    const li = document.createElement('li');
    li.id = 'node-' + data.nid;
    if (data.type === 'question' ||
        data.type === 'standalone') {
        li.classList.add(data.type);
    }
    let content;
    if (data.type === 'question') {
        content = `
            <a href="/cms/q/${encodeURIComponent(data.id)}">
                ${escapeHtml(data.text ?? '')}
            </a>
        `;
    } else if (data.type === 'standalone') {
        content = escapeHtml(data.text ?? '');
    } else {
        content = escapeHtml(data.type) + ' #' +
                  escapeHtml(data.id);
    }
    li.innerHTML = `
        <div>${content}</div>
        <div class="controls">
            <form method="post">
                <input type="hidden"
                       name="nid"
                       value="${data.nid}">
                <div class="controls buttons move">
                  <button type="submit"
                          name="action"
                          value="move_up">↑</button>
                  <button type="submit"
                          name="action"
                          value="move_down">↓</button>
                </div>
                <button type="submit"
                        name="action"
                        value="delete_node">✕</button>
            </form>
        </div>
    `;

    route.appendChild(li);
}

function escapeHtml(value) {
    const div = document.createElement('div');
    div.textContent = value;
    return div.innerHTML;
}

let topicCheckboxes;
let questionSelect;

function getRequiredTopics() {
    const required = new Set();
    document.querySelectorAll('#route li.question').forEach(li => {
        const questionID = li.id.replace('node-', '');
        const option = questionSelect.querySelector(
            'option[value="question:' + questionID + '"]'
        );
        if (!option) {
            console.warn('Question option not found:', questionID);
            return;
        }
        const topics = JSON.parse(option.dataset.topics || '[]');
        topics.forEach(id => required.add(String(id)));
    });
    return required;
}

function updateRequiredTopics() {
    if (!topicCheckboxes) return;
    topicCheckboxes.forEach(cb => {
        const required = cb.dataset.required === '1';
        cb.checked = required || cb.checked;
        cb.disabled = required;
    });
    filterQuestions();
}

function filterQuestions() {
    if (!questionSelect || !topicCheckboxes) return;
    const selected = [...topicCheckboxes]
        .filter(cb => cb.checked)
        .map(cb => cb.value);
    questionSelect.querySelectorAll('option[data-topics]')
        .forEach(option => {
            const topics = JSON.parse(option.dataset.topics || '[]');
            const matches = selected.length === 0 ||
                topics.some(id => selected.includes(String(id)));
            option.hidden = !matches;
        });
}
</script>
</head>
<body class="cms routes">

<?php if (!empty($_SESSION['message'])): ?>
<script>
alert(<?= json_encode($_SESSION['message']) ?>);
</script>
<?php
unset($_SESSION['message']);
endif;
?>

<form method="post" id="routeinfo">
    <label>
        Titel
        <input
            type="text"
            name="routeName"
            value="<?= htmlspecialchars($routeInfo['routeName']) ?>"
            required>
    </label>
    <label><a href="<?= $siteUrl . '/' .
                    htmlspecialchars($routeInfo['shareCode']) ?>">
            <?= $siteUrl . '/' ?>
           </a>
        <input
            type="text"
            id="shareCode"
            name="shareCode"
            value="<?= htmlspecialchars($routeInfo['shareCode']) ?>"
            required>
            <script>
            document
                .getElementById('shareCode')
                .addEventListener('input', function () {
                    this.value = this.value
                        .toLowerCase()
                        .replace(/[^a-z0-9_-]/g, '');
                });
            </script>
    </label>
    <button type="submit" class="save" name="action" value="save_route">
      Speichern
    </button>
</form>


<ol id="route">
<?php foreach($route as $node): ?>
<li
    id="node-<?= (int)$node['NID'] ?>"
    class="<?= htmlspecialchars($node['isType'], ENT_QUOTES, 'UTF-8') ?>"
>
 <div>
<?php
  switch($node['isType']){
      case 'question':
          echo '<a href="/cms/q/' . (int)$node['isID'] . '">';
          echo htmlspecialchars($node['question']);
          echo '</a>';
          break;
      case 'standalone':
          echo htmlspecialchars($node['isID']);
          break;
      default:
          echo htmlspecialchars($node['isType'])
             . ' #'
             . htmlspecialchars($node['isID']);
  }
?>
 </div>
 <div class="controls">
 <form method="post">
  <input
   type="hidden"
   name="nid"
   value="<?= $node['NID'] ?>">
<div class="controls buttons move">
  <button
   name="action"
   value="move_up">↑</button>
  <button
   name="action"
   value="move_down">↓</button>
</div>
  <button
   name="action"
   value="delete_node">✕</button>
 </form>
 </div>
</li>
<?php endforeach; ?>
</ol>

<form method="post" id="addNodeForm">
<select name="node" required>
<option value="" disabled selected>-- Node wählen --</option>
    <optgroup label="Fragen">
        <?php foreach ($allQuestions as $question): ?>
            <option value="question:<?= (int)$question['QID'] ?>"
                    data-topics="<?= htmlspecialchars(
                    json_encode(
                        $question['topicIDs']
                            ? array_map(
                                'intval',
                                explode(',', $question['topicIDs'])
                            )
                            : []
                    ),
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
            >
                <?= htmlspecialchars($question['question']) ?>
            </option>
        <?php endforeach; ?>
    </optgroup>
    <optgroup label="Standalone">
        <?php foreach ($standalone as $file): ?>
            <option value="standalone:<?= htmlspecialchars($file) ?>">
                <?= htmlspecialchars($file) ?>
            </option>
        <?php endforeach; ?>
    </optgroup>
</select>
    <button type="submit" name="action" value="add_node">
        Hinzufügen
    </button>
</form>

<div class="routetopics">
    <h2>Themengebiete</h2>
    <?php foreach ($allTopics as $topic): ?>
        <?php
        $tid = (string)$topic['TID'];
        $required = in_array($tid, $routeTopicIDs, true);
        ?>
        <label>
            <input
                type="checkbox"
                class="topic-filter"
                value="<?= htmlspecialchars($tid) ?>"
                <?= $required ? 'checked disabled' : '' ?>
                data-required="<?= $required ? '1' : '0' ?>"
            >
            <?= htmlspecialchars($topic['topic']) ?>
        </label>
    <?php endforeach; ?>
</div>

<form method="post">
<h2 id="endsheet">Endsheet</h2>
<div class="sheetedit">
<?php if ($endsheet): ?>
    <input type="hidden"
           name="endsheet_id"
           value="<?= $endsheet['EID'] ?>">
    <textarea id="endsheet_content" name="endsheet_text" class="sheetedit"><?=
      htmlspecialchars($endsheet['endsheet']) ?></textarea>
    <div id="sheet_editor" class="sheetedit"></div>
<?php endif; ?>
<button type="submit" name="create_endsheet">
    Leeres Endsheet anlegen
</button>
</div>
<div class="sheetedit button">
<select name="existing_endsheet_id" class="sheetedit">
    <option value="" disabled selected>-- Bestehendes Endsheet auswählen --</option>
    <?php foreach ($allEndsheets as $e): ?>
        <option value="<?= $e['EID'] ?>">
            <?= htmlspecialchars(substr(strip_tags($e['endsheet']), 0, 40)) ?> ...
        </option>
    <?PHP ENDforeach; ?>
</select>
<button type="submit" name="add_existing_endsheet" class="add factsheet">
    Dieses Endsheet verwenden
</button>
</div>
<div class="sheetedit saveall">
<button type="submit" class="save">Endsheet speichern</button>
</div>
</form>
<script src="/assets/vendor/purify.min.js"></script>
<script src="/assets/js/pellclean.js"></script>
<script src="/assets/vendor/pell.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const textarea = document.getElementById('endsheet_content');
    const editorElement = document.getElementById('sheet_editor');
    // NO ENDSHEET CURRENTLY ASSIGNED TO THIS ROUTE
    if (!textarea || !editorElement) {
        return;
    }
    const editor = pell.init({
        element: editorElement,
        defaultParagraphSeparator: 'p',
        styleWithCSS: false,
        actions: [
            'heading1',
            'bold',
            'italic',
            'underline',
            'ulist',
            'link'
        ],
        onChange: html => {
            textarea.value = cleanFactsheetHtml(html);
        }
    });
    // PASTE AS PLAIN TEXT ONLY
    editor.content.addEventListener('paste', event => {
        event.preventDefault();
        const text = event.clipboardData.getData('text/plain');
        document.execCommand('insertText', false, text);
    });
    //
    installEnterHandler(editor.content);
    // LOAD EXISTING CONTENT
    editor.content.innerHTML = cleanFactsheetHtml(textarea.value);
});
</script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('input', () => {
            form.classList.add('unsaved');
        });
    });
});
</script>

<?php include __DIR__ . '/cms-footer.php'; ?>

</body>
</html>
