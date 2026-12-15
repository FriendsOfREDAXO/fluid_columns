<picture>
  <source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/FriendsOfREDAXO/fluid_columns/assets/banner-dark.png">
  <img src="https://raw.githubusercontent.com/FriendsOfREDAXO/fluid_columns/assets/banner.png" alt="fluid_columns – Spalten mit echten Modulen für REDAXO 5">
</picture>

# fluid_columns – Spalten mit echten Modulen für REDAXO 5

Ein Block „Spalten“, in dessen Spalten ganz normale Module stehen: Text, Bilder, Downloads, eigene Module.
Gebaut nach dem Prinzip des Spalten-Moduls aus [fluid](https://github.com/KLXM/fluid) – **für REDAXO 5, ohne fluid**.

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/FriendsOfREDAXO/fluid_columns/assets/spalten-dark.png">
  <img src="https://raw.githubusercontent.com/FriendsOfREDAXO/fluid_columns/assets/spalten.png" alt="Backend: zwei Spalten-Blöcke in der Spaltenansicht, die Blöcke stehen nebeneinander in ihren Spalten" width="720">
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

- funktionieren alle Module in Spalten wie überall sonst (Eingabe, Ausgabe, Rechte, online/offline, Aktionen). Ist der Spalten-Block offline, erscheint die ganze Gruppe nicht im Frontend; im Backend sind seine Blöcke gedimmt.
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
  <source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/FriendsOfREDAXO/fluid_columns/assets/untereinander-dark.png">
  <img src="https://raw.githubusercontent.com/FriendsOfREDAXO/fluid_columns/assets/untereinander.png" alt="Ansicht Untereinander: Blöcke eingerückt unter dem Spalten-Block mit dem Hinweis Spalte 1 von 2" width="560">
</picture>

In der Spaltenansicht erscheint die Werkzeugleiste eines Blocks erst beim Überfahren (oder per Tastatur). Seltene
Aktionen – Spalte wechseln, aus den Spalten lösen, kopieren, ausschneiden, löschen – liegen im Menü **⋯**.

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/FriendsOfREDAXO/fluid_columns/assets/menue-dark.png">
  <img src="https://raw.githubusercontent.com/FriendsOfREDAXO/fluid_columns/assets/menue.png" alt="Werkzeugleiste eines Blocks in einer Spalte mit geöffnetem Menü" width="720">
</picture>

Bearbeiten und Hinzufügen in einer Spalte öffnen sich **als Dialog über den Spalten**. Die Spalten bleiben dabei
nebeneinander stehen. Alle Widgets funktionieren darin wie gewohnt (TinyMCE, MForm samt Repeater, MediaPlace,
Linkmap, Auswahllisten). Esc oder ✕ wirken wie „Abbrechen“.

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/FriendsOfREDAXO/fluid_columns/assets/dialog-dark.png">
  <img src="https://raw.githubusercontent.com/FriendsOfREDAXO/fluid_columns/assets/dialog.png" alt="Block in Spalte 1 als Dialog bearbeiten" width="720">
</picture>

**Historie und Arbeitsversion:** Jede Änderung an Spalten und Reihenfolge legt vorher einen Schnappschuss in der
Historie an (structure/history) und lässt sich dort zurücknehmen. Die Vorschau eines alten Stands zeigt die Spalten
so, wie sie damals waren. Mit Arbeitsversion (structure/version, auch zusammen mit workversion) wirkt alles auf die
gerade bearbeitete Version; Spalten und Breiten gehen beim Übernehmen in die Live-Version mit.

**Modulauswahl:** „Block in Spalte N hinzufügen“ ist dieselbe Auswahl wie „Block hinzufügen“ (Core-Fragment
`module_select.php`). Ist module_organizer installiert, öffnet sich dessen Dialog.

Die Gruppen halten sich selbst stimmig, auch nach Einfügen mit bloecks: Ein Block ohne Spalte mitten in einer Gruppe
kommt in die Spalte des nächsten Blocks; ein Block mit Spalte ohne Spalten-Block davor steht wieder normal auf der Seite.

### Mit bloecks (Kopieren, Ausschneiden, Einfügen, Ziehen)

Ab bloecks 5.4.0 bleiben ein Spalten-Block und seine Blöcke immer beisammen:

- **Kopieren/Ausschneiden** eines Spalten-Blocks nimmt alle seine Blöcke mit.
- **Einfügen:** Ein Spalten-Block landet nie mitten in anderen Spalten, sondern dahinter. Ein einzelner Block übernimmt
  die Spalte an der Stelle, an der er eingefügt wird (außerhalb von Spalten keine).
- **Ziehen:** Ein Spalten-Block nimmt seine Blöcke mit (am Kopf des Spalten-Blocks greifen). Ab bloecks 5.4.0 lassen
  sich in der Spaltenansicht außerdem Blöcke in eine Spalte, aus den Spalten heraus und zwischen Spalten ziehen
  (bloecks-Ablageflächen). In der Listenansicht bleiben Blöcke in Spalten an ihrem Spalten-Block.

Mit älteren bloecks-Versionen lassen sich Spalten-Blöcke weder kopieren, ausschneiden noch ziehen.

### Blöcke in den Spalten ziehen

In der Spaltenansicht lässt sich jeder Block am Kopf greifen und innerhalb seiner Spalte umsortieren oder in eine andere
Spalte desselben Spalten-Blocks ziehen, auch in eine leere. Ein Platzhalter zeigt die Zielstelle. Nach dem Ablegen wird
gespeichert (mit Schnappschuss für die Historie) und die Seite neu geladen.

Es zieht immer genau ein Mechanismus:

- **bloecks ab 5.4.0 mit Drag & Drop:** bloecks übernimmt alles – ganze Spalten-Blöcke, Blöcke zwischen den Spalten,
  von außen in eine Spalte und aus den Spalten heraus. Ein Spalten-Block lässt sich nicht in eine Spalte ziehen.
- **ohne bloecks (oder älteres bloecks, Drag & Drop aus):** das eigene Ziehen von fluid_columns (ohne Bibliothek, mit Maus,
  Stift und Touch) innerhalb eines Spalten-Blocks; aus dem Spalten-Block heraus geht es dann über „Aus den Spalten lösen“.

Ohne Maus gibt es „In Spalte N“ und die Pfeile im ⋯-Menü.

### Spaltenbreiten mit Greifern

Bei Rastern mit verstellbaren Breiten (in der Auswahl mit **↔** markiert) sitzt in der Spaltenansicht zwischen zwei
Spalten ein **Greifer**. Er rastet in den Einheiten des Rasters ein (meist Zwölftel), die Nachbarspalte gleicht aus.
Über jeder Spalte steht ihre Breite, z. B. „6/12“. Gespeichert wird sofort, nur für diesen einen Spalten-Block.

- **Ziehen** mit Maus, Stift oder Finger
- **Tastatur:** Greifer mit Tab ansteuern, ← → (oder ↑ ↓) je eine Einheit, Pos1/Ende bis zum Anschlag. Gespeichert wird
  kurz nach der letzten Taste. Bildschirmleser sagen die Breiten beider Spalten an.
- **Doppelklick oder Entf:** zurück zu den Breiten des Rasters
- Jede Spalte bleibt mindestens eine Einheit breit. In schmalen Fenstern stehen die Spalten untereinander, dort gibt es
  keine Greifer.

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/FriendsOfREDAXO/fluid_columns/assets/breiten-dark.png">
  <img src="https://raw.githubusercontent.com/FriendsOfREDAXO/fluid_columns/assets/breiten.png" alt="Spaltenansicht mit drei Spalten 3/12, 6/12 und 3/12, zwischen den Spalten je ein Greifer, der erste hervorgehoben" width="720">
</picture>

Dieselben Breiten lassen sich im Formular des Spalten-Blocks auch als Zahlen eintragen („9, 3“). Leer bedeutet:
Breiten des Rasters. Passt die Eingabe nicht zum Raster (Summe, Spaltenzahl), gelten die Breiten des Rasters und es
erscheint ein Hinweis.

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/FriendsOfREDAXO/fluid_columns/assets/breiten-formular-dark.png">
  <img src="https://raw.githubusercontent.com/FriendsOfREDAXO/fluid_columns/assets/breiten-formular.png" alt="Formular des Spalten-Blocks: Raster-Karten, verstellbare mit ↔ markiert, darunter das Feld Eigene Spaltenbreiten mit 9, 3" width="560">
</picture>

Die Breiten stehen am Slice (`fluid_widths`) und wandern mit beim Kopieren (auch mit bloecks), in die Arbeitsversion
und zurück. Wechselt das Raster eines Blocks, gelten wieder die Breiten des neuen Rasters, sofern die eigenen nicht
passen. Wer die Live-Version nicht bearbeiten darf, kann dort auch keine Breiten ändern.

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
  <source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/FriendsOfREDAXO/fluid_columns/assets/raster-dark.png">
  <img src="https://raw.githubusercontent.com/FriendsOfREDAXO/fluid_columns/assets/raster.png" alt="Raster verwalten: Schlüssel, Name, Spaltenzahl, Breiten und HTML mit Platzhaltern" width="720">
</picture>

Im Spalten-Block wählt die Redaktion das Raster als Karte mit Vorschau der Breiten:

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/FriendsOfREDAXO/fluid_columns/assets/raster-waehlen-dark.png">
  <img src="https://raw.githubusercontent.com/FriendsOfREDAXO/fluid_columns/assets/raster-waehlen.png" alt="Raster wählen im Spalten-Block" width="560">
</picture>

Mitgeliefert sind fünf Raster mit eigenem, schlankem CSS (`fc-grid`, unter **Einstellungen** abschaltbar), alle mit
verstellbaren Breiten. Mit eigenem
Markup (UIkit, Bootstrap …) braucht es dieses CSS nicht. Mehr Blöcke als Spalten im Raster (etwa nach einem Wechsel von
drei auf zwei Spalten): Sie stehen in der letzten Spalte, es geht nichts verloren.

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/FriendsOfREDAXO/fluid_columns/assets/einstellungen-dark.png">
  <img src="https://raw.githubusercontent.com/FriendsOfREDAXO/fluid_columns/assets/einstellungen.png" alt="Einstellungen: CSS für die mitgelieferten Raster einbinden" width="720">
</picture>

### Verstellbare Breiten im Raster

Ein Raster wird verstellbar, sobald im HTML die Breiten als Platzhalter stehen. Dazu gehört unter „Einheiten“ die Summe
aller Spalten:

| Platzhalter | ergibt | Beispiel bei 8 von 12 |
|---|---|---|
| `{{w1}}` … `{{w4}}` | Anzahl Einheiten | `8` |
| `{{w1:frac}}` … `{{w4:frac}}` | gekürzter Bruch | `2-3` |

**Tailwind** (12 Einheiten):

```html
<div class="grid gap-8 md:grid-cols-12">
    <div class="md:col-span-{{w1}}">{{col1}}</div>
    <div class="md:col-span-{{w2}}">{{col2}}</div>
</div>
```

Tailwind erzeugt nur Klassen, die es im Quelltext findet. `md:col-span-{{w1}}` erkennt es nicht, deshalb gehören
`md:col-span-1` bis `md:col-span-12` in die Safelist (Tailwind 4: `@source inline("md:col-span-{1..12}");`).

**Bootstrap** (12 Einheiten): `<div class="col-md-{{w1}}">{{col1}}</div>` in einer `row`.

**UIkit** (6 Einheiten): UIkit kennt Halbe, Drittel, Viertel, Fünftel und Sechstel, aber keine Zwölftel. Mit
6 Einheiten und dem Bruch entstehen nur Klassen, die es gibt (`1-6`, `1-3`, `1-2`, `2-3`, `5-6`):

```html
<div class="uk-grid" uk-grid>
    <div class="uk-width-{{w1:frac}}@m">{{col1}}</div>
    <div class="uk-width-{{w2:frac}}@m">{{col2}}</div>
</div>
```

**Eigenes CSS** (12 Einheiten, so sind die mitgelieferten Raster gebaut):

```html
<div class="fc-grid fc-grid--12 fc-grid--cols-2">
    <div class="fc-col fc-span-{{w1}}">{{col1}}</div>
    <div class="fc-col fc-span-{{w2}}">{{col2}}</div>
</div>
```

„Breiten“ sind die Startwerte (z. B. `2 1` → 8 und 4 von 12). Raster ohne diese Platzhalter, etwa aus Gridblock
übernommene, bleiben fest: Ihre Breiten gelten nur für die Vorschau im Backend.

## Hell und dunkel

Die Farben folgen dem Farbschema des REDAXO-Backends (hell, dunkel oder automatisch). Ein Orange markiert
Spalten-Blöcke und Spalten, wie in fluid.

| Hell | Dunkel |
|---|---|
| <img src="https://raw.githubusercontent.com/FriendsOfREDAXO/fluid_columns/assets/spalten.png" alt="Spaltenansicht hell" width="380"> | <img src="https://raw.githubusercontent.com/FriendsOfREDAXO/fluid_columns/assets/spalten-dark.png" alt="Spaltenansicht dunkel" width="380"> |
| <img src="https://raw.githubusercontent.com/FriendsOfREDAXO/fluid_columns/assets/dialog.png" alt="Dialog hell" width="380"> | <img src="https://raw.githubusercontent.com/FriendsOfREDAXO/fluid_columns/assets/dialog-dark.png" alt="Dialog dunkel" width="380"> |
| <img src="https://raw.githubusercontent.com/FriendsOfREDAXO/fluid_columns/assets/breiten.png" alt="Greifer hell" width="380"> | <img src="https://raw.githubusercontent.com/FriendsOfREDAXO/fluid_columns/assets/breiten-dark.png" alt="Greifer dunkel" width="380"> |
| <img src="https://raw.githubusercontent.com/FriendsOfREDAXO/fluid_columns/assets/raster-waehlen.png" alt="Raster wählen hell" width="380"> | <img src="https://raw.githubusercontent.com/FriendsOfREDAXO/fluid_columns/assets/raster-waehlen-dark.png" alt="Raster wählen dunkel" width="380"> |

## Module, die nicht in Spalten gehören

Manche Module passen nicht in eine Spalte, etwa ein Bühnenbild über die volle Breite oder ein Slider mit eigenem Raster. Unter **Spalten → Einstellungen → „Nicht in Spalten“** lassen sie sich ausschließen. Gespeichert wird der Modul-Schlüssel, bei Modulen ohne Schlüssel die ID.

Ausgeschlossene Module

- fehlen bei **„Block in Spalte … hinzufügen“** (auch mit module_organizer, der dieselbe Liste bekommt),
- bekommen im Menü keinen Eintrag **„Spalte ▾“**, die API lehnt das Verschieben in eine Spalte ab,
- werden beim Ziehen mit bloecks von den Spalten nicht angenommen,
- landen nicht versehentlich in einer Gruppe: Wird ein solcher Block zwischen zwei Blöcke einer Spalte gezogen oder eingefügt, schiebt fluid_columns ihn hinter die Spalten.

Blöcke, die schon in einer Spalte stehen, bleiben dort und sind im Backend mit „Modul ist für Spalten ausgeschlossen“ gekennzeichnet. So ändert sich an bestehenden Seiten nichts, nur weil ein Modul neu ausgeschlossen wird.

Per Code geht es über den Extension Point `FLUID_COLUMNS_MODULE_ALLOWED` (Subjekt `bool`, Parameter `module_id` und `module_key`):

```php
rex_extension::register('FLUID_COLUMNS_MODULE_ALLOWED', static function (rex_extension_point $ep) {
    return 'hero' === $ep->getParam('module_key') ? false : $ep->getSubject();
});
```

## Module erkennen, dass sie in einer Spalte stehen

Mit `FriendsOfRedaxo\FluidColumns\Context` fragt ein Modul ab, ob es in einer Spalte steht, und blendet zum Beispiel eine Einstellung „volle Breite“ aus oder verzichtet auf seinen Container.

```php
<?php
use FriendsOfRedaxo\FluidColumns\Context;

// Modulausgabe: $this übergeben – gilt auf der Website, in der Vorschau und im Backend
if (Context::inColumn($this)) {
    echo '<div class="teaser">…</div>';               // ohne eigenen Container
} else {
    echo '<div class="uk-container"><div class="teaser">…</div></div>';
}
```

```php
<?php
// Moduleingabe: ohne Argument – beim Bearbeiten und bei „Block in Spalte … hinzufügen“
if (!\FriendsOfRedaxo\FluidColumns\Context::inColumn()) {
    // Feld „volle Breite“ nur außerhalb der Spalten anbieten
}
```

| Methode | Rückgabe |
|---|---|
| `Context::inColumn($this)` | `true`, wenn der Block in einer Spalte steht |
| `Context::column($this)` | Nummer der Spalte (1–4), sonst `0` |
| `Context::columns($this)` | Anzahl der Spalten des Rasters, sonst `0` |
| `Context::share($this)` | Anteil der Spalte an der Breite, z. B. `0.5` bei 50 / 50 oder `0.3333` bei 4 von 12 Einheiten; außerhalb `1.0` |
| `Context::layout($this)` | Slice-ID des Spalten-Blocks, sonst `0` |

Ohne Argument gilt auf der Website der Block, den das Spalten-Modul gerade ausgibt, im Backend der Block im Formular. `share()` berücksichtigt eigene Spaltenbreiten (Greifer bzw. „Eigene Spaltenbreiten“), etwa um Bildgrößen passend zu wählen.

## Spalten-Modul erweitern (Section, Container …)

„Spalten“ ist ein normales Modul. Wer Einstellungen für den ganzen Block braucht – Hintergrund der Section,
Breite des Containers, Abstände –, ergänzt sie direkt im Modul. `REX_VALUE[1]` gehört dem Raster, alles ab
`REX_VALUE[2]` ist frei. Updates des AddOns lassen ein vorhandenes Modul unangetastet.

Eingabe:

```php
<?php echo \FriendsOfRedaxo\FluidColumns\ModuleInput::render('REX_VALUE[1]'); ?>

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
$grid = \FriendsOfRedaxo\FluidColumns\Layout::output($this);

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

## Nachfolger von slice_columns

fluid_columns löst [slice_columns](https://github.com/FriendsOfREDAXO/slice_columns) ab, das nicht mehr
weiterentwickelt wird. Die beiden arbeiten verschieden: slice_columns gibt jedem Block eine eigene Breite, und das
Template muss die Blöcke in einer Zeile anordnen. Bei fluid_columns fasst ein Spalten-Block seine Blöcke zusammen und
gibt das ganze Raster aus. Eine automatische Übernahme gibt es nicht, beide AddOns können aber nebeneinander laufen.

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

MIT, Friends Of REDAXO – siehe [LICENSE](LICENSE)
