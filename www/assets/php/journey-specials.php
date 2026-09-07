<?php
/* ========================================================================= */
/* SHOW DASHBOARD
============================================================================ */
function showDashboard(): void {

  echo '<main>';

  if (isset($_SESSION['UserName'])) {
      $UserNameInput = 'value="' . $_SESSION['UserName']  . '"';
  } else {
      $UserNameInput = 'placeholder="SPITZNAME"';
  }
  if (isset($_SESSION['UserKey'])) {
      $UserKeyInput = 'value="' . $_SESSION['UserKey']  . '"';
  } else {
      $UserKeyInput = 'placeholder="KEYCODE"';
  }

  echo '<form method="post">';
  echo '    <input type="text" name="UserName" ';
  echo      $UserNameInput . ' required>';
  echo '    <input type="text" name="UserKey" ';
  echo      $UserKeyInput . ' required>';
  echo '    <button type="submit">Continue</button>';
  echo '</form>';

  echo '</main>';
}
/* ========================================================================= */
