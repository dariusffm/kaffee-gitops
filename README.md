# Kaffeemaschinen-Status: Pipeline trifft Argo CD

Begleit-Repo zur Artikelserie „Pipeline trifft Argo CD“. Eine kleine Symfony-App zeigt,
ob die Kaffeemaschine im Flur gerade Kaffee liefert. Drumherum entsteht Teil für Teil eine
Pipeline, die jeden Commit prüft, baut und über Argo CD ausliefert.

Alles läuft auf dem eigenen Rechner. Nötig sind nur Git und Docker mit Compose.

**Linux-Kernel 6.15 oder neuer:** Mit einem älteren startet Talos 1.14 nicht in Docker. `kaffee bau` und
`kaffee betrieb` brechen dann mit einem Hinweis ab. Das betrifft zum Beispiel Debian 13 mit seinem
Standard-Kernel 6.12. Welchen Kernel Docker nutzt, zeigt dieser Befehl:

```bash
docker info --format '{{.KernelVersion}}'
```

Ist er zu alt, hilft unter Linux ein neuerer Kernel (bei Debian aus den Backports), auf dem Mac ein Update
von Docker Desktop und unter Windows `wsl --update`.

**Unter Linux auch das Modul `br_netfilter`:** Ohne das Modul findet die Pipeline Forgejo nicht. Bei Docker Desktop
ist es schon geladen. Fehlt es, meldet `kaffee` das ebenfalls. So lädst du es, auch für die nächsten Starts:

```bash
sudo modprobe br_netfilter
echo br_netfilter | sudo tee /etc/modules-load.d/kaffee.conf
```

## Schnellstart

```bash
git clone https://github.com/dariusffm/kaffee-gitops.git
cd kaffee-gitops

docker compose run --rm kaffee bau        # Cluster 1: Pipeline baut die App und gibt sie frei
docker compose run --rm kaffee betrieb    # Cluster 2: Argo CD rollt sie aus
docker compose run --rm kaffee status     # Was läuft gerade?
docker compose run --rm kaffee aufraeumen # Beide Cluster entfernen, daten/ bleibt
```

Der erste `bau` dauert ein paar Minuten, weil Images geladen werden. Danach geht es schneller.

Es läuft immer nur ein Cluster. `bau` hält den Betrieb an und umgekehrt, damit der Rechner
nicht im RAM versinkt. Ein Cluster bekommt höchstens 2 GiB, dazu kommen Forgejo und die Registry.
Die Daten bleiben beim Umschalten erhalten.

## Der Weg eines Commits

1. `kaffee bau` schickt deinen Arbeitsstand als Commit auf `main` ins lokale Forgejo.
2. Die Pipeline (`.forgejo/workflows/ausliefern.yaml`) baut das Image und legt es in die Registry.
3. Sie schreibt den Digest des Images auf den Branch `betrieb`. Das ist die Freigabe.
4. `kaffee betrieb` startet Cluster 2. Argo CD liest `cluster/apps/kaffee` vom Branch `betrieb` und
   rollt aus: erst PostgreSQL, dann Migration und Startdaten, dann die App.

Die Pipeline braucht keine Zugangsdaten zum Betriebs-Cluster. Scheitert der Bau, bleibt `betrieb`, wie es war.

## Zum Umschauen

| Was | Link | Benutzer / Passwort | läuft mit |
|---|---|---|---|
| Forgejo (Git, Pipeline) | http://127.0.0.1:3080 | `barista` / `kaffee-demo` | immer |
| Argo CD | https://127.0.0.1:3443 | `admin` / `kaffee-demo` | `betrieb` |
| Kaffee-App (Test) | http://127.0.0.1:3081 | `kaffeetrinker` oder `barista` | `bau`, ab Teil 6 |
| Kaffee-App (Betrieb) | http://127.0.0.1:3082 | `kaffeetrinker` oder `barista` / `kaffee-demo` | `betrieb` |

Argo CD nutzt ein selbstsigniertes Zertifikat, der Browser warnt deshalb einmal.
`kaffee bau` und `kaffee betrieb` zeigen die passenden Links am Ende selbst an.

### Eigenes Passwort

```bash
KAFFEE_PASSWORT=mein-langes-passwort docker compose run --rm kaffee bau
```

Gilt für Forgejo, Argo CD und die Kaffee-App. Für die App danach auch `kaffee betrieb` mit
demselben Passwort aufrufen. 8 bis 72 Zeichen, erlaubt sind Buchstaben, Ziffern und `. _ @ % + = -`.
Das Demo-Passwort ist absichtlich einfach, weil alle Oberflächen nur auf `127.0.0.1` hängen.
So gehört es auf keinen echten Server.

Wer in dieses Forgejo pushen darf, steuert über den Runner ein privilegiertes Docker und damit
praktisch den Rechner. Deshalb nur lokal betreiben, keine fremden Repos darauf laufen lassen und
am besten ein eigenes Passwort setzen.

## Was steckt drin?

```
app/        Die Kaffee-App (Symfony 8.2, PHP 8.5, Doctrine, PostgreSQL 18), DDD mit Tests
.forgejo/   Die Pipeline
werkzeug/   Werkzeug-Container mit talosctl, kubectl, Terraform und dem Befehl „kaffee“
cluster/    Talos-Patches, Forgejo-Runner (Cluster 1), Argo CD und die App-Manifeste (Cluster 2)
compose.yaml  Registry, Forgejo und der Werkzeug-Container
docs/       Zu jedem Teil der Serie eine Anleitung zum Ausprobieren
daten/      Alles Lokale: Images, Forgejo, Datenbank, Zugänge (gitignored)
```

- Zwei Kubernetes-Cluster mit Talos Linux in Docker: `kaffee-bau` für die Pipeline
  (ab Teil 6 auch für die Testumgebung), `kaffee-betrieb` für Argo CD und den Betrieb.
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

Das Laufzeit-Image (nginx und PHP-FPM in einem Container, ohne root) hat einen eigenen Test. Er
startet es mit denselben Schranken wie Kubernetes und prüft unter anderem, dass der Container
endet, wenn einer der beiden Prozesse stirbt:

```bash
cd app && sh tests/laufzeit.sh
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
Anmeldung noch Sitzung: `/gesundheit` antwortet nur bei erreichbarer Datenbank mit 200
(sonst 503; kommt gar keine Verbindung zustande, nach etwa 2 Sekunden). `/lebt` gibt es nur im Laufzeit-Image, dort antwortet
PHP-FPM selbst.

Vor nginx steht kein Proxy, deshalb ist `trusted_proxies` nicht gesetzt: Kopfzeilen wie
`X-Forwarded-For` ignoriert die App. Wer einen Ingress davorstellt, muss das anpassen.

## Die Serie

Jeder Teil hat einen Git-Tag. Mit `git switch --detach teil-1` steht das Repo genau so da
wie im Artikel.

| Teil | Thema | Tag |
|---|---|---|
| 1 | [Minimale Pipeline: bauen, freigeben, ausliefern](docs/teil-01.md) | `teil-1` |
| 2 | PHPUnit in der Pipeline | folgt |
| 3 | PHPStan und Codestil | folgt |
| 4 | Toter Code und KI-Schlamperei | folgt |
| 5 | gitleaks, hadolint, kubeconform, Deptrac | folgt |
| 6 | Testumgebung und Smoke-Test vor der Freigabe | folgt |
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

- Getestet auf macOS mit Docker Desktop 4.103 und auf Debian 13 (x86_64) mit Kernel 7.3 und Docker 29.10.
  Unter Windows ist es nicht getestet.
- Erreicht `kaffee` den Cluster unter Docker Desktop nicht, prüfe unter Settings → Resources → Network die
  Option „Enable host networking“.
- Unter Linux gehören Dateien unter `daten/` root, `rm -rf daten/` braucht dort `sudo`.
- Wer `kaffee` schon vor den festen Links genutzt hat, legt die Cluster einmal neu an:
  `kaffee aufraeumen`, dann `kaffee bau`.

## Unterstützung

Du willst so etwas im eigenen Team aufbauen oder hängst an einer Stelle fest?
Schreib mir gern auf LinkedIn: [Darius Pauly](https://www.linkedin.com/in/darius-pauly/).

## Lizenz

Apache-2.0, siehe [LICENSE](LICENSE).
