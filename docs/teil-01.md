# Teil 1: Bauen, freigeben, ausliefern

Die kleinste Pipeline, die etwas Echtes ausliefert. Sie baut ein Image und gibt es frei, Argo CD
rollt es aus. Tests, Scans und eine Testumgebung kommen erst in den nächsten Teilen dazu.

## Wo steht was?

| Datei | Aufgabe |
|---|---|
| `.forgejo/workflows/ausliefern.yaml` | Die Pipeline: Image bauen, in die Registry legen, Digest auf `betrieb` schreiben |
| `app/Dockerfile` | Das Image. Die Stage `laufzeit` enthält nginx und PHP-FPM, ohne root |
| `cluster/apps/kaffee/` | Was Argo CD ausrollt: Datenbank, Migration, App |
| `cluster/betrieb/kaffee/` | Was vorher da sein muss: Namespace, Platte, Argo-CD-Projekt und Application |
| `werkzeug/kaffee` | Der Befehl `kaffee`, der alles startet und auf den richtigen Stand wartet |

## Selbst ausprobieren

### 1. Einmal komplett durchlaufen

```bash
docker compose run --rm kaffee bau &&
  docker compose run --rm kaffee betrieb
```

Danach läuft die App auf http://127.0.0.1:3082, Anmeldung mit `barista` / `kaffee-demo`.

### 2. Etwas ändern

Ändere in `app/templates/dashboard/index.html.twig` die Überschrift `Maschinen` in `Kaffee für alle`.
Dann noch einmal `kaffee bau` und `kaffee betrieb` wie oben. Du musst nichts committen, `bau` schickt
deinen Arbeitsstand ins lokale Forgejo.

### 3. Zurück zur vorigen Version

Das geht erst nach Schritt 2, denn du brauchst mindestens zwei Freigaben. Jede Freigabe ist ein Commit
auf dem Branch `betrieb`, zurück geht es deshalb mit Git:

```bash
git clone -b betrieb http://barista@127.0.0.1:3080/barista/kaffeemaschine.git ../betrieb-klon &&
  git -C ../betrieb-klon revert --no-edit HEAD &&
  git -C ../betrieb-klon push &&
  docker compose run --rm kaffee betrieb
```

In Git müssen dafür `user.name` und `user.email` gesetzt sein. Git fragt nach dem Passwort, das ist
`kaffee-demo`. Argo CD holt sich danach das vorige Image, gebaut wird nichts. Den Ordner
`../betrieb-klon` löschst du anschließend, beim nächsten Mal wird er neu geklont. Das Schema der
Datenbank dreht ein `git revert` nicht zurück.

## Warum so?

- **Die Pipeline fasst den Betriebs-Cluster nie an.** Sie braucht keine Zugangsdaten dafür, Argo CD holt
  sich den Stand selbst aus Git. Wer auf `main` oder `betrieb` schreiben darf,
  bestimmt aber, was dort läuft.
- **Digest statt Tag.** Ein Tag kann morgen auf ein anderes Image zeigen, ein Digest nicht.
- **Die Freigabe startet keine neue Pipeline.** Der Workflow hört nur auf `main`, der Digest landet auf
  `betrieb`.
- **Erst die Datenbank, dann die Migration, dann die App.** Das regeln die Sync-Waves. Scheitert die
  Migration, wird die neue App nicht ausgerollt. Die alte läuft weiter, solange das Schema zu ihr passt.
- **Die Daten überleben den Cluster.** Sie liegen in `daten/datenbank` auf deinem Rechner.

## Was hier noch fehlt

Diese Pipeline liefert auch eine kaputte App aus, solange sie sich bauen lässt. In Teil 2 laufen deshalb
die PHPUnit-Tests vor der Freigabe.
