<?php

/* ========================================================================= */
/* POST DATA
============================================================================ */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (($_POST['action'] ?? '') === 'new_route') {

        $query = $db->prepare("
            INSERT INTO routes
                (routeName, shareCode)
            VALUES
                (?, ?)
        ");
        $query->execute([
            'Neue Route',
            date('ymdHis')
        ]);

        $rid = $db->lastInsertId();
        header("Location: /cms/r/".$rid);
        exit;
    }

    if (($_POST['action'] ?? '') === 'delete_route') {

        $rid = (int)$_POST['rid'];
        // DELETE ALL NODES FIRST
        $query = $db->prepare("
            DELETE FROM nodes_route
            WHERE routeID = ?
        ");
        $query->execute([$rid]);

        // DELETE THE NODE ITSELF
        $query = $db->prepare("
            DELETE FROM routes
            WHERE RID = ?
        ");
        $query->execute([$rid]);

        header("Location: /cms/r/manager");
        exit;
    }

}

/* ========================================================================= */
/* GET DATA
============================================================================ */

/* GET ROUTES
---------------------------------------------------------------------------- */
$query = $db->query("
    SELECT
        r.RID,
        r.routeName,
        r.shareCode,
        COUNT(n.NID) AS nodeCount
    FROM routes r
    LEFT JOIN nodes_route n
        ON n.routeID = r.RID
    GROUP BY r.RID
    ORDER BY r.routeName
");
$routes = $query->fetchAll(PDO::FETCH_ASSOC);

/* ========================================================================= */

?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/assets/css/base.css" />
    <link rel="stylesheet" href="/assets/css/cms.css" />
</head>
<body class="cms routes manager">
<table>
 <tr>
  <th>Titel</th>
  <th>shareCode</th>
  <th></th>
 </tr>
<?php foreach ($routes as $route): ?>
 <tr>
  <td><?= htmlspecialchars($route['routeName']) ?></td>
  <td><?= htmlspecialchars($route['shareCode']) ?></td>
  <td><a href="/cms/r/<?= $route['RID'] ?>" class="button">Bearbeiten</a></td>
  <td>
    <form method="post" style="display:inline">
        <input
            type="hidden"
            name="rid"
            value="<?= $route['RID'] ?>">
        <button
            type="submit"
            name="action"
            value="delete_route"
            onclick="return confirm('Diese Route wirklich löschen?');">
            Löschen
        </button>
    </form>
 </td>
 </tr>
<?php endforeach; ?>
</table>

<form method="post">
 <button
    name="action"
    class="new route"
    value="new_route">
  Neue Route anlegen
 </button>
</form>

<?php include __DIR__ . '/cms-footer.php'; ?>

</body>
</html>
