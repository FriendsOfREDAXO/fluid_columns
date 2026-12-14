<picture>
  <source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/KLXM/fluid_columns/assets/banner-dark.png">
  <img src="https://raw.githubusercontent.com/KLXM/fluid_columns/assets/banner.png" alt="fluid_columns – Spalten mit echten Modulen für REDAXO 5">
</picture>

# fluid_columns – Spalten mit echten Modulen für REDAXO 5

Ein Block „Spalten“, in dessen Spalten ganz normale Module stehen: Text, Bilder, Downloads, eigene Module.
Gebaut nach dem Prinzip des Spalten-Moduls aus [fluid](https://github.com/KLXM/fluid) – **für REDAXO 5, ohne fluid**.

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/KLXM/fluid_columns/assets/spalten-dark.png">
  <img src="https://raw.githubusercontent.com/KLXM/fluid_columns/assets/spalten.png" alt="Backend: zwei Spalten-Blöcke in der Spaltenansicht, die Blöcke stehen nebeneinander in ihren Spalten" width="720">
</picture>

## Wie es funktioniert

Die Blöcke einer Spalte werden **nicht im Spalten-Block gespeichert**. Sie bleiben echte Slices des Artikels und folgen
direkt auf den Spalten-Block. Jeder trägt die Nummer seiner Spalte (`fluid_col`, 1–4):

```
Spalten         Raster „2 Spalten · 66 / 33“
  Text          Spalte 1
  Bilder        Spalte 2
  Downloads     Spalte 2
Text            (keine Spalte – wieder normal auf der Seite)
```

Die Gruppe endet beim ersten Block ohne Spalte. Auf der Website gibt der Spalten-Block die Blöcke seiner Spalten im
gewählten Raster aus. Dadurch:

- funktionieren alle Module in Spalten wie überall sonst (Eingabe, Ausgabe, Rechte, online/offline, Aktionen)
- sehen Medien in Verwendung, Suche, Kopieren von Artikeln und Sprachen die Blöcke wie jeden anderen Block
- bleibt beim späteren Wechsel zu fluid (REDAXO 6) das Datenmodell gleich

## Bedienung

- **Spalten anlegen:** Block „Spalten“ einfügen und ein Raster wählen.
- **Block in eine Spalte setzen:** In der Vorschau des Spalten-Blocks „Block in Spalte N hinzufügen …“ wählen. Ein Block,
  der vor einem Block einer Spalte eingefügt wird, landet automatisch in derselben Spalte.
- **Spalte wechseln:** Im Menü des Blocks „In Spalte N“. Ein Block direkt unter den Spalten kann so auch hineinwandern.
- **Aus den Spalten lösen:** Der Block steht danach direkt unter den Spalten.
- **Verschieben:** Ein Spalten-Block wandert mit all seinen Blöcken. Blöcke in Spalten wandern innerhalb ihrer Spalte.
- **Spalten löschen:** Die Blöcke der Spalten bleiben erhalten und stehen danach untereinander.

### Ansicht im Backend

Wie in fluid stehen die Blöcke einer Spalte **nebeneinander in ihren Spalten** (Ansicht „Spalten“). Der Schalter am
Spalten-Block wechselt auf **„Untereinander“**: Die Blöcke stehen dann eingerückt unter dem Spalten-Block, mit farbiger
Kante und dem Hinweis „Spalte 2 von 2“. Die Wahl merkt sich der Browser.

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/KLXM/fluid_columns/assets/untereinander-dark.png">
  <img src="https://raw.githubusercontent.com/KLXM/fluid_columns/assets/untereinander.png" alt="Ansicht Untereinander: Blöcke eingerückt unter dem Spalten-Block mit dem Hinweis Spalte 1 von 2" width="560">
</picture>

In der Spaltenansicht erscheint die Werkzeugleiste eines Blocks erst beim Überfahren (oder per Tastatur). Seltene
Aktionen – Spalte wechseln, aus den Spalten lösen, kopieren, ausschneiden, löschen – liegen im Menü **⋯**.

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/KLXM/fluid_columns/assets/menue-dark.png">
  <img src="https://raw.githubusercontent.com/KLXM/fluid_columns/assets/menue.png" alt="Werkzeugleiste eines Blocks in einer Spalte mit geöffnetem Menü" width="720">
</picture>

Bearbeiten und Hinzufügen in einer Spalte öffnen sich **als Dialog über den Spalten**. Die Spalten bleiben dabei
nebeneinander stehen. Alle Widgets funktionieren darin wie gewohnt (TinyMCE, MForm samt Repeater, MediaPlace,
Linkmap, Auswahllisten). Esc oder ✕ wirken wie „Abbrechen“.

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/KLXM/fluid_columns/assets/dialog-dark.png">
  <img src="https://raw.githubusercontent.com/KLXM/fluid_columns/assets/dialog.png" alt="Block in Spalte 1 als Dialog bearbeiten" width="720">
</picture>

Die Gruppen halten sich selbst stimmig, auch nach Einfügen mit bloecks: Ein Block ohne Spalte mitten in einer Gruppe
kommt in die Spalte des nächsten Blocks; ein Block mit Spalte ohne Spalten-Block davor steht wieder normal auf der Seite.

### Mit bloecks (Kopieren, Ausschneiden, Einfügen, Ziehen)

Ab bloecks 5.4.0 bleiben ein Spalten-Block und seine Blöcke immer beisammen:

- **Kopieren/Ausschneiden** eines Spalten-Blocks nimmt alle seine Blöcke mit.
- **Einfügen:** Ein Spalten-Block landet nie mitten in anderen Spalten, sondern dahinter. Ein einzelner Block übernimmt
  die Spalte an der Stelle, an der er eingefügt wird (außerhalb von Spalten keine).
- **Ziehen:** Ein Spalten-Block nimmt seine Blöcke mit. Blöcke in Spalten werden nicht einzeln gezogen, dafür gibt es
  „In Spalte N“ und die Pfeile.

Mit älteren bloecks-Versionen lassen sich Spalten-Blöcke weder kopieren, ausschneiden noch ziehen.

## Raster

Unter **Spalten → Raster** (Admin) legt ihr fest, welche Raster es gibt und welches HTML auf der Website entsteht. Die
Spalten stehen im HTML als `{{col1}}` bis `{{col4}}`:

```html
<div class="uk-grid" uk-grid>
    <div class="uk-width-2-3@m">{{col1}}</div>
    <div class="uk-width-1-3@m">{{col2}}</div>
</div>
```

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/KLXM/fluid_columns/assets/raster-dark.png">
  <img src="https://raw.githubusercontent.com/KLXM/fluid_columns/assets/raster.png" alt="Raster verwalten: Schlüssel, Name, Spaltenzahl, Breiten und HTML mit Platzhaltern" width="720">
</picture>

Im Spalten-Block wählt die Redaktion das Raster als Karte mit Vorschau der Breiten:

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/KLXM/fluid_columns/assets/raster-waehlen-dark.png">
  <img src="https://raw.githubusercontent.com/KLXM/fluid_columns/assets/raster-waehlen.png" alt="Raster wählen im Spalten-Block" width="560">
</picture>

Mitgeliefert sind fünf Raster mit eigenem, schlankem CSS (`fc-grid`, unter **Einstellungen** abschaltbar). Mit eigenem
Markup (UIkit, Bootstrap …) braucht es dieses CSS nicht. Mehr Blöcke als Spalten im Raster (etwa nach einem Wechsel von
drei auf zwei Spalten): Sie stehen in der letzten Spalte, es geht nichts verloren.

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/KLXM/fluid_columns/assets/einstellungen-dark.png">
  <img src="https://raw.githubusercontent.com/KLXM/fluid_columns/assets/einstellungen.png" alt="Einstellungen: CSS für die mitgelieferten Raster einbinden" width="720">
</picture>

## Hell und dunkel

Die Farben folgen dem Farbschema des REDAXO-Backends (hell, dunkel oder automatisch). Ein Orange markiert
Spalten-Blöcke und Spalten, wie in fluid.

| Hell | Dunkel |
|---|---|
| <img src="https://raw.githubusercontent.com/KLXM/fluid_columns/assets/spalten.png" alt="Spaltenansicht hell" width="380"> | <img src="https://raw.githubusercontent.com/KLXM/fluid_columns/assets/spalten-dark.png" alt="Spaltenansicht dunkel" width="380"> |
| <img src="https://raw.githubusercontent.com/KLXM/fluid_columns/assets/dialog.png" alt="Dialog hell" width="380"> | <img src="https://raw.githubusercontent.com/KLXM/fluid_columns/assets/dialog-dark.png" alt="Dialog dunkel" width="380"> |
| <img src="https://raw.githubusercontent.com/KLXM/fluid_columns/assets/raster-waehlen.png" alt="Raster wählen hell" width="380"> | <img src="https://raw.githubusercontent.com/KLXM/fluid_columns/assets/raster-waehlen-dark.png" alt="Raster wählen dunkel" width="380"> |

## Spalten-Modul erweitern (Section, Container …)

„Spalten“ ist ein normales Modul. Wer Einstellungen für den ganzen Block braucht – Hintergrund der Section,
Breite des Containers, Abstände –, ergänzt sie direkt im Modul. `REX_VALUE[1]` gehört dem Raster, alles ab
`REX_VALUE[2]` ist frei. Updates des AddOns lassen ein vorhandenes Modul unangetastet.

Eingabe:

```php
<?php echo \KLXM\FluidColumns\ModuleInput::render('REX_VALUE[1]'); ?>

<div class="form-group">
    <label for="fc-section">Hintergrund</label>
    <select class="form-control" id="fc-section" name="REX_INPUT_VALUE[2]">
        <?php foreach (['' => 'Keiner', 'uk-section-muted' => 'Grau', 'uk-section-primary' => 'Farbig'] as $value => $label): ?>
            <option value="<?= $value ?>"<?= 'REX_VALUE[2]' === $value ? ' selected' : '' ?>><?= $label ?></option>
        <?php endforeach ?>
    </select>
</div>
```

Ausgabe:

```php
<?php
$grid = \KLXM\FluidColumns\Layout::output($this);

// im Backend die Vorschau ohne Rahmen zeigen
if (rex::isBackend()) {
    echo $grid;
    return;
}
?>
<section class="uk-section REX_VALUE[2]">
    <div class="uk-container"><?= $grid ?></div>
</section>
```

Statt einfacher Felder geht natürlich auch MForm oder ein eigenes Formular. Wichtig ist nur, dass die Eingabe
`ModuleInput::render('REX_VALUE[1]')` und die Ausgabe `Layout::output($this)` enthält.

## Umstieg von Gridblock

> **Nur reines Gridblock.** Die Einstellungen des Gridblock-Plugins **contentsettings** werden nicht übernommen.
> Ist das Plugin installiert, aber in keinem Gridblock genutzt, ist das kein Problem. Sobald ein Gridblock
> Inhaltseinstellungen hat, bricht der Probelauf mit einer Meldung pro Block ab. Diese Einstellungen dann vorher
> zurücksetzen oder ins Spalten-Modul übertragen (siehe [Spalten-Modul erweitern](#spalten-modul-erweitern-section-container-)).

```bash
bin/console fluid_columns:migrate-gridblock            # Probelauf: was würde umgestellt
bin/console fluid_columns:migrate-gridblock --run      # umstellen und Ausgabe vorher/nachher vergleichen
bin/console fluid_columns:migrate-gridblock --rollback # zurück auf den Stand vor der Umstellung
```

- Jede **Gridblock-Vorlage** wird zu einem Raster mit **demselben HTML** (`REX_GRID[n]` → `{{coln}}`). Auf der Website
  ändert sich nichts.
- Jeder **Gridblock** wird zum Spalten-Block, seine **Inhaltsmodule** werden echte Blöcke direkt dahinter, mit ihren
  Werten (auch MForm-Daten), ihrem Status und ihrer Spalte. **Container- und Abschnitts-Einstellungen der Module**
  (Breite, Abstände, Farben …) sind Werte der Module und gehen 1:1 mit.
- Der Probelauf bricht ab, wenn etwas nicht sicher übertragbar ist: gesetzte **Inhaltseinstellungen** des Plugins
  contentsettings, Vorlagen mit PHP oder anderen `REX_`-Variablen, mblock-Daten, gelöschte Module.
- Nach `--run` vergleicht der Befehl die Ausgabe jedes betroffenen Artikels vorher und nachher und meldet Abweichungen.
- Der alte Stand liegt in `rex_fluid_columns_gridblock_backup`; `--rollback` stellt ihn wieder her.

Erst wenn alles umgestellt und geprüft ist, Gridblock deinstallieren. **Vorher die Datenbank sichern.**

## Gut zu wissen

- Spalten in Spalten gibt es nicht.
- In Modulen ist `REX_SLICE_ID` jetzt die ID des eigenen Blocks (bei Gridblock war es die des Gridblocks).
- Deinstallieren geht erst, wenn es keine Spalten-Blöcke und keine Blöcke in Spalten mehr gibt.

## Später: Wechsel zu fluid

fluid speichert Spalten genauso: ein Layout-Block und danach die Blöcke mit ihrer Spalte (dort in den `tunes` des
Blocks). Beim Wechsel wandert `fluid_col` in die `tunes`; die Reihenfolge der Blöcke bleibt.

## Lizenz

MIT, KLXM Crossmedia GmbH
