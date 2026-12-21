# Werkzeug-Container: alles, was man außer Docker braucht.
# Versionen sind fest, damit jeder Artikel-Tag denselben Stand liefert.
# Ausnahme: die apk-Pakete kommen in der Version, die Alpine 3.23 gerade ausliefert.
FROM hashicorp/terraform:1.17.3 AS terraform

FROM alpine:3.23.6
ARG TARGETARCH
ARG TALOS_VERSION=v1.14.8
# Prüfsummen aus sha256sum.txt des Talos-Releases v1.14.8.
ARG TALOSCTL_SHA256_amd64=cb13f4841d9c41763bf5e95a8a069bfac5d5e914bb99d4d0f3d53ce3b63a7ece
ARG TALOSCTL_SHA256_arm64=8ccbb38dce92262f72f1f520b19c64c1f74cae9f21e3419f86aaf170cb0083b0
# Passend zur Kubernetes-Version, die Talos v1.14.8 startet.
ARG KUBECTL_VERSION=v1.37.1
# Prüfsummen aus kubectl.sha256 des Releases v1.37.1 (fest, nicht beim Bauen nachgeladen).
ARG KUBECTL_SHA256_amd64=65691ff77eb6fa44c908b77a1082c9f092c3b9733b5cefabec0d1104890e21a8
ARG KUBECTL_SHA256_arm64=ff749f4b78d9c4f1ec87307df9b50119ed819e2094aa9810cb9acffc3286c8c7

# apache2-utils: htpasswd erzeugt den bcrypt-Hash für das Argo-CD-Passwort.
RUN apk add --no-cache bash curl git jq ca-certificates docker-cli apache2-utils

COPY --from=terraform /bin/terraform /usr/local/bin/terraform

RUN curl -fsSL -o /usr/local/bin/talosctl \
      "https://github.com/siderolabs/talos/releases/download/${TALOS_VERSION}/talosctl-linux-${TARGETARCH}" \
 && if [ "$TARGETARCH" = arm64 ]; then sum="$TALOSCTL_SHA256_arm64"; else sum="$TALOSCTL_SHA256_amd64"; fi \
 && echo "$sum  /usr/local/bin/talosctl" | sha256sum -c - \
 && chmod +x /usr/local/bin/talosctl

RUN curl -fsSL -o /usr/local/bin/kubectl \
      "https://dl.k8s.io/release/${KUBECTL_VERSION}/bin/linux/${TARGETARCH}/kubectl" \
 && if [ "$TARGETARCH" = arm64 ]; then sum="$KUBECTL_SHA256_arm64"; else sum="$KUBECTL_SHA256_amd64"; fi \
 && echo "$sum  /usr/local/bin/kubectl" | sha256sum -c - \
 && chmod +x /usr/local/bin/kubectl

# Alles, was die Werkzeuge ablegen, landet im Repo unter daten/ (in .gitignore).
ENV HOME=/repo/daten/home \
    TALOSCONFIG=/repo/daten/zugang/talosconfig \
    KUBECONFIG=/repo/daten/zugang/kubeconfig

WORKDIR /repo
