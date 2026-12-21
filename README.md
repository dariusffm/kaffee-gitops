# Kaffeemaschinen-Status: Pipeline trifft Argo CD

Begleit-Repo zur Artikelserie „Pipeline trifft Argo CD“. Eine kleine Symfony-App zeigt,
ob die Kaffeemaschine im Flur gerade Kaffee liefert. Drumherum entsteht Teil für Teil eine
Pipeline, die jeden Commit prüft, baut und über Argo CD ausliefert.

Alles läuft auf dem eigenen Rechner. Nötig ist nur Docker.

## Schnellstart

```bash
git clone https://github.com/dariusffm/kaffee-gitops.git
cd kaffee-gitops

docker compose run --rm kaffee bau        # Cluster 1: Forgejo, Runner, Pipeline
docker compose run --rm kaffee betrieb    # Cluster 2: Argo CD
docker compose run --rm kaffee status     # Was läuft gerade?
docker compose run --rm kaffee aufraeumen # Beide Cluster entfernen, daten/ bleibt
```

Der erste `bau` dauert ein paar Minuten, weil Images geladen werden. Danach geht es schneller.

Es läuft immer nur ein Cluster. `bau` hält den Betrieb an und umgekehrt, damit der Rechner
nicht im RAM versinkt. Die Daten bleiben beim Umschalten erhalten.

## Zum Umschauen

| Was | Link | Benutzer / Passwort | läuft mit |
|---|---|---|---|
| Forgejo (Git, Pipeline) | http://127.0.0.1:3080 | `barista` / `kaffee-demo` | immer |
| Argo CD | https://127.0.0.1:3443 | `admin` / `kaffee-demo` | `betrieb` |
| Kaffee-App (Test) | http://127.0.0.1:3081 | `kaffeetrinker` oder `barista` | `bau`, ab Teil 1 |
| Kaffee-App (Betrieb) | http://127.0.0.1:3082 | `kaffeetrinker` oder `barista` | `betrieb`, ab Teil 1 |

Argo CD nutzt ein selbstsigniertes Zertifikat, der Browser warnt deshalb einmal.
`kaffee bau` und `kaffee betrieb` zeigen die passenden Links am Ende selbst an.

### Eigenes Passwort

```bash
KAFFEE_PASSWORT=mein-langes-passwort docker compose run --rm kaffee bau
```

Mindestens 8 Zeichen, erlaubt sind Buchstaben, Ziffern und `. _ @ % + = -`.
Das Demo-Passwort ist absichtlich einfach, weil alle Oberflächen nur auf `127.0.0.1` hängen.
So gehört es auf keinen echten Server.

## Was steckt drin?

```
app/        Die Kaffee-App (Symfony 8.2, PHP 8.5, Doctrine, PostgreSQL 18), DDD mit Tests
werkzeug/   Werkzeug-Container mit talosctl, kubectl, Terraform und dem Befehl „kaffee“
cluster/    Talos-Patches, Forgejo-Runner (Cluster 1), Argo CD (Cluster 2)
compose.yaml  Registry, Forgejo und der Werkzeug-Container
daten/      Alles Lokale: Images, Forgejo, Datenbank, Zugänge (gitignored)
```

- Zwei Kubernetes-Cluster mit Talos Linux in Docker: `kaffee-bau` für die Pipeline und
  die Testumgebung, `kaffee-betrieb` für Argo CD und den Betrieb.
- Forgejo mit Actions-Runner im Cluster: Die Pipeline läuft lokal, ohne Cloud-Konto.
- Eine Registry, die ihre Images unter `daten/registry` ablegt.
- Versionen sind fest, damit jeder Teil der Serie in einem Jahr noch genauso läuft.

### Die App und ihre Tests

Die App folgt Domain-Driven Design. Unter `app/src/Kaffeebetrieb/` liegen vier Schichten:
`Domain` (die Kaffeemaschine und ihre Regeln, reines PHP), `Application` (ein Befehl je
Anwendungsfall, Abfragen für die Anzeige), `Infrastructure` (Doctrine und PostgreSQL) und
`UI` (die Controller, dünn: Befehl bauen, Handler aufrufen, Ausnahme in Meldung übersetzen).
Ein Architekturtest wacht darüber, dass die Domäne kein Framework kennt und die Oberfläche
nie die Infrastruktur.

Alle Tests laufen gegen eine Wegwerf-Datenbank in Docker, die danach wieder verschwindet.
PHP und Composer stecken im Test-Image, auf dem Rechner braucht es auch hier nur Docker.
Der erste Lauf lädt die PHP- und JavaScript-Pakete aus dem Netz:

```bash
cd app && sh tests/integrationstests.sh
```

### Oberfläche ansehen

```bash
cd app && sh tests/vorschau.sh
```

Das Skript startet eine Wegwerf-Datenbank, legt die Maschinen Flur und Küche an, baut das
CSS mit Tailwind und stellt die App auf http://127.0.0.1:3090. Anmelden kannst du dich als
`kaffeetrinker` (bezieht Kaffee) oder `barista` (darf zusätzlich Wasser und Bohnen nachfüllen
und entkalken), beide mit dem Passwort `kaffee-demo`. Mit Strg-C verschwindet alles wieder.
Der erste Lauf lädt die Tailwind-Binary und die JavaScript-Pakete aus dem Netz.

### Umgebungsvariablen der App

Die App liest keine `.env`-Datei. Alle Werte kommen aus der Umgebung des Prozesses:

| Variable | Bedeutung |
|---|---|
| `APP_ENV`, `APP_SECRET` | Umgebung (`prod`, `dev`, `test`) und Schlüssel für Sitzungen |
| `DATABASE_URL` | PostgreSQL-Verbindung |
| `DEFAULT_URI` | Basis-Adresse für Links außerhalb eines Requests |
| `KAFFEE_PASSWORT_HASH` | Passwort-Hash für `kaffeetrinker` und `barista`, erzeugt mit `docker run --rm -i php:8.5-cli-alpine php -r 'echo password_hash(trim(fgets(STDIN)), PASSWORD_BCRYPT);'` (Passwort eintippen, Eingabetaste; es landet nicht in der Shell-Verlaufsliste) |

Die Sitzung läuft über ein Cookie mit `httponly` und `samesite=lax`. `secure` setzt Symfony
nur bei HTTPS selbst; lokal über HTTP bleibt es aus. `/lebt` und `/gesundheit` brauchen weder
Anmeldung noch Sitzung: `/lebt` antwortet immer, `/gesundheit` nur bei erreichbarer Datenbank
(sonst 503).

## Die Serie

Jeder Teil hat einen Git-Tag. Mit `git switch --detach teil-1` steht das Repo genau so da
wie im Artikel.

| Teil | Thema | Tag |
|---|---|---|
| 1 | Minimale Pipeline: bauen, testen, ausliefern | folgt |
| 2 | PHPUnit in der Pipeline | folgt |
| 3 | PHPStan und Codestil | folgt |
| 4 | Toter Code und KI-Schlamperei | folgt |
| 5 | gitleaks, hadolint, kubeconform, Deptrac | folgt |
| 6 | Smoke-Test und Freigabe über den Branch `betrieb` | folgt |
| 7 | Playwright | folgt |
| 8 | Trivy | folgt |
| 9 | SBOM, Cosign und Kyverno | folgt |
| 10 | Mutationstests mit Infection | folgt |
| 11 | Renovate | folgt |
| 12 | Argo CD im Betrieb | folgt |
| 13 | Trivy Operator | folgt |
| 14 | Argo Rollouts | folgt |
| 15 | FrankenPHP | folgt |

## Bekannte Grenzen

- Getestet auf macOS mit Docker Desktop. Unter Linux gehören Dateien unter `daten/` noch
  root, `rm -rf daten/` braucht dort `sudo`. Der Linux-Test steht noch aus.
- Wer `kaffee` schon vor den festen Links genutzt hat, legt die Cluster einmal neu an:
  `kaffee aufraeumen`, dann `kaffee bau`.

## Unterstützung

Du willst so etwas im eigenen Team aufbauen oder hängst an einer Stelle fest?
Schreib mir gern auf LinkedIn: [Darius Pauly](https://www.linkedin.com/in/darius-pauly/).

## Lizenz

Apache-2.0, siehe [LICENSE](LICENSE).
