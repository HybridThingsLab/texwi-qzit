<?php
/* ========================================================================= */
/* SHOW DASHBOARD
============================================================================ */
function showDashboard(): void {

  echo '<main class="dashboard">';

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

  echo '<h2>Wie schaut es aus im Moment?</h2>';

  echo '<ul class="stats">';
  echo '<li>63 Fragen beantwortet.</li>';
  echo '<li>Davon 40 richtig (d.h. 23 falsch)</li>';
  echo '<li>Das ist eine Trefferquote von ca. 63,5&nbsp;%.</li>';
  echo '<li>Du hast dir im Durchschnitt 5.6&nbsp;Sekunden Zeit pro Frage genommen.</li>';
  echo '<li>Deine schnellste Antwort kam nach 3.6&nbsp;Sekunden (&quot;<a href="/q/1">Woher kommt Baumwolle?</a>&quot;). Die Antwort war leider falsch.</li>';
  echo '<li>Am längsten gebraucht hast du für die Antwort auf die Frage &quot;<a href="/q/8">Warum kann ein Wollpullover trotz höherem Kaufpreis nachhaltiger sein?</a>&quot; und zwar 32.7&nbsp;Sekunden. Die Antwort war richtig.</li>';
  echo '</ul>';

  echo '<p class="h2"><a href="/another/question">Zufällige Frage beantworten!</a></p>';

  echo '<h2>Nicht richtig beantworte Fragen. Nochmal versuchen!</h2>';
  echo '<ul class="questions">';?>
<li><a href="/q/2">Warum ist Baumwolle nicht automatisch nachhaltig?</a></li>
<li><a href="/q/3">Woraus besteht Baumwolle?</a></li>
<li><a href="/q/4">Wie viel Wasser wird durchschnittlich benötigt, um genug Baumwolle für ein einziges T-Shirt zu produzieren?</a></li>
<li><a href="/q/5">Welche dieser Tiergruppen liefern Wollfasern für die Textilherstellung?</a></li>
<li><a href="/q/6">Warum nimmt Wolle Gerüche oft langsamer an als viele Kunstfasern?</a></li>
<li><a href="/q/7">Welche besondere Eigenschaft besitzt die Oberfläche von Wollfasern?</a></li>
<li><a href="/q/8">Warum kann ein Wollpullover trotz höherem Kaufpreis nachhaltiger sein?</a></li>
<li><a href="/q/9">Woraus werden die meisten Kunstfasern hergestellt?</a></li>
<li><a href="/q/10">Welche Aussage zu Kunstfasern stimmt?</a></li>
<li><a href="/q/11">Warum werden Kunstfasern häufig in Sportbekleidung eingesetzt?</a></li>
<li><a href="/q/12">Warum werden Kunstfasern häufig mit Naturfasern gemischt?</a></li>
<li><a href="/q/13">Polyacryl wird häufig als Ersatz für welche Naturfaser verwendet?</a></li>
<li><a href="/q/14">Welcher Nachhaltigkeitsaspekt wird bei Kleidungsstücken aus Polyacryl häufig kritisch diskutiert?</a></li>
<li><a href="/q/15">Aus welchem Rohstoff wird Polyacryl hergestellt?</a></li>
<li><a href="/q/16">Warum muss ein Pullover aus Polyacryl häufig öfter gewaschen werden als ein Wollpullover?</a></li>
<li><a href="/q/17">Welche Naturfaser wird durch Viskose häufig ersetzt oder ergänzt?</a></li>
<li><a href="/q/18">Warum ist Viskose nicht automatisch so nachhaltig, wie ihr natürlicher Ursprung vermuten lässt?</a></li>
<li><a href="/q/19">Welche Aussage über Viskose ist richtig?</a></li>
<li><a href="/q/20">Warum wird Viskose als halbsynthetische Faser bezeichnet?</a></li>
<li><a href="/q/21">Was ist alles Teil der Lieferkette eines T-Shirts?</a></li>
<li><a href="/q/22">Wozu sind Lieferanten verpflichtet?</a></li>
<li><a href="/q/23">Warum ist Transparenz in der textilen Lieferkette so schwierig?</a></li>
<li><a href="/q/24">Wie viele Unternehmen sind typerschweise an der Produktion eines T-Shirts beteiligt?</a></li>
  <?php
  echo '</ul>';

  echo '</main>';
}
/* ========================================================================= */
