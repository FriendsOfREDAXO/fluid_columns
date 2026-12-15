# Changelog

## 1.0.0-beta7

- **Module für Spalten ausschließen:** Einstellungen → „Nicht in Spalten“ oder Extension Point `FLUID_COLUMNS_MODULE_ALLOWED`. Ausgeschlossene Module fehlen bei „Block in Spalte … hinzufügen“ und im Menü „Spalte“, die API und die bloecks-Ablageflächen lehnen sie ab; zwischen Spaltenblöcke gezogen, landen sie hinter den Spalten. Bestehende Blöcke in Spalten bleiben und werden gekennzeichnet
- **Spalten-Kontext für Module:** `Context::inColumn()`, `column()`, `columns()`, `share()` und `layout()` – in Modulausgabe (mit `$this`, Website und Backend) und Moduleingabe, z. B. um „volle Breite“ oder den Container in Spalten wegzulassen
- Schmale Spalten in der Spaltenansicht: Der Knopf „Block in Spalte … hinzufügen“ ragte über die Spalte hinaus. Ab einer Spaltenbreite unter 260 px steht dort nur „+ Block“; Screenreader lesen weiterhin den vollen Text

## 1.0.0-beta6

- Ruhigere Spaltenansicht: Spalten mit feiner durchgehender Linie statt gestricheltem Rahmen, Blöcke eines offline geschalteten Spalten-Blocks nur gedimmt ohne Rahmen. Gestrichelt bleiben nur die Ablageziele beim Ziehen

## 1.0.0-beta5

- Nach dem Speichern eines Spaltenblocks im Dialog ließ sich die Seite nicht mehr scrollen: REDAXO lädt nach dem Speichern nur den Inhalt neu, die Scroll-Sperre des Dialogs blieb stehen. Esc wirkt außerdem nur noch auf einen geöffneten Dialog

## 1.0.0-beta4

- Spaltenzuordnung im Block-Menü als ein Dropdown „Spalte ▾“ statt einzelner Knöpfe „→ Spalte 1/2/3“ und „Aus den Spalten lösen“ – spart Platz in der Werkzeugleiste. In der Spalten-Ansicht stehen die Einträge wie bisher im „⋯“-Menü
- Menüs („Spalte ▾“, „⋯“) bei offline-Blöcken lesbar: eigene Schriftfarbe statt der hellen Kopfzeilen-Schrift, das offene Menü liegt über der Offline-Maske

## 1.0.0-beta3

- Einfügen mit bloecks „Darüber“/„Darunter“: Der Block übernimmt die Spalte des Zielblocks – über oder unter einem Block außerhalb der Spalten bleibt er außerhalb, unter einem Spalten-Block landet er in dessen erster Spalte
- Mit bloecks 5.4.0: Ziehen zwischen den Spalten springt nicht mehr aus dem Spalten-Block heraus, wenn der Zeiger die Lücke zwischen zwei Spalten kreuzt

## 1.0.0-beta2

- Spaltenbreiten je Spalten-Block mit Greifern in der Spaltenansicht ändern: rastet in Einheiten ein (meist Zwölftel),
  Nachbarspalte gleicht aus, Tastatur (Pfeile, Pos1/Ende, Entf), Doppelklick setzt zurück; alternativ als Zahlen im
  Formular des Spalten-Blocks
- Raster mit verstellbaren Breiten: Platzhalter `{{w1}}` (Einheiten) und `{{w1:frac}}` (Bruch, z. B. für UIkit) im HTML,
  Feld „Einheiten“ (12 für Tailwind/Bootstrap/eigenes CSS, 6 für UIkit). Raster ohne Platzhalter bleiben fest.
- Mitgelieferte Raster für neue Installationen mit 12er-Grid (`fc-span-N`); vorhandene Raster bleiben bei einem Update
  unverändert
- Neue Spalte `fluid_widths` am Slice (update.php legt sie an)
- Jetzt ein AddOn von Friends Of REDAXO, Nachfolger von slice_columns. Namespace `FriendsOfRedaxo\FluidColumns`
  (vorher `KLXM\FluidColumns` – Ein- und Ausgabe des Spalten-Moduls aus beta1 entsprechend anpassen)
- Fehler behoben: Stand ein Block ohne Spalte zwischen Spalten-Block und erstem Spaltenblock, holte die automatische
  Korrektur ihn in die Gruppe und warf zugleich den eigentlichen Spaltenblock hinaus. Die Korrektur arbeitet jetzt der
  Reihe nach mit dem schon korrigierten Stand.
- Historie (structure/history): Verschieben, Spalte wechseln, Lösen, Breiten, automatische Korrekturen sowie Ziehen und
  Einfügen mit bloecks legen vorher einen Schnappschuss an – alles lässt sich zurücknehmen. Die Vorschau eines alten
  Stands zeigt die Spalten richtig.
- Arbeitsversion (structure/version, auch mit workversion): Alle Aktionen wirken auf die bearbeitete Version; die
  Live-Version nur mit dem Recht darauf
- „Block in Spalte N hinzufügen“ nutzt das Core-Fragment `module_select.php` – wie „Block hinzufügen“, mit
  module_organizer dessen Dialog
- Blöcke in der Spaltenansicht ziehen: innerhalb einer Spalte umsortieren und zwischen den Spalten eines Spalten-Blocks
  verschieben (auch in leere Spalten). Eigene Umsetzung ohne Bibliothek (Maus, Stift, Touch, Esc bricht ab), unabhängig
  von bloecks und ohne Konflikt mit dessen Ziehen der ganzen Spalten-Blöcke
- Mit bloecks ab 5.4.0 (Ablageflächen) zieht bloecks auch in, aus und zwischen den Spalten; die Spalte wird beim
  Speichern aus der Ablagefläche gesetzt. Dann ist das eigene Ziehen aus – nie laufen beide zugleich.
- Ziehen ohne Springen: Spalten und Raster behalten während des Ziehens ihre Höhe, die Ablagefläche wird nur umrandet
- Spalten-Block offline: seine Blöcke erscheinen gedimmt mit gestricheltem Rahmen und dem Hinweis „Spalten-Block
  offline“; bei Hover, Fokus und im Bearbeiten-Dialog normal. Im Frontend fehlt die ganze Gruppe.
- Dialog: größeres Schließen-Kreuz mit Hand-Zeiger und Hover
- ⋯-Menü: schmaler, lange Texte umbrechen, liegt über der Navigation
- Sicherheit: Alle Aktionen der API (Spalte wechseln, verschieben, Breiten) prüfen jetzt das CSRF-Token

## 1.0.0-beta1

- Erste Fassung: Block „Spalten“ mit echten Slices als Spalteninhalt (Datenmodell wie in fluid)
- Raster mit freiem HTML (`{{col1}}` … `{{col4}}`), fünf mitgelieferte Raster mit eigenem CSS
- Backend: Markierung der Spaltenblöcke, „Block in Spalte N hinzufügen“, Spalte wechseln, aus den Spalten lösen,
  Verschieben ganzer Layouts
- Umstieg von Gridblock per Konsole mit Probelauf, Vergleich der Ausgabe und Rücknahme
- Backend: Spaltenansicht wie in REDAXO 6 (umschaltbar auf „Untereinander“), Werkzeugleisten beim Überfahren,
  seltene Aktionen im ⋯-Menü, Bearbeiten und Hinzufügen in Spalten als Dialog
- bloecks (ab 5.4.0): Spalten-Blöcke werden mit ihren Blöcken kopiert, ausgeschnitten, eingefügt und gezogen;
  mit älterem bloecks sind diese Aktionen für Spalten-Blöcke gesperrt
- Spalten-Modul darf im Projekt erweitert werden (eigene Felder ab REX_VALUE[2], z. B. Section/Container);
  Updates lassen ein vorhandenes Modul unangetastet
- Einfärbung wie fluid (Orange), passend zum hellen und dunklen Backend
