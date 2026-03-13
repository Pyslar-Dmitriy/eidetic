---
name: Production Server Infrastructure
description: SSH access details, running Docker stacks, host nginx setup, and port assignments for the production server at 46.225.51.1
type: project
---

## Server Access
- IP: 46.225.51.1
- SSH user: claude (uses sudo with password for privileged ops)
- SSH password: stored in `.env` as SERVER_SSH_PASSWORD
- sudo requires password (use `echo "PASSWORD" | sudo -S ...`)

## Hardware
- 2 vCPUs, 3.7 GB RAM, 38 GB disk (23 GB free as of 2026-03-12)
- No swap configured

## Host nginx
- Manages SSL via Certbot (Let's Encrypt)
- Vhosts in `/etc/nginx/sites-available/`, symlinked to `sites-enabled/`
- `connection_upgrade` map defined in `/etc/nginx/sites-available/eideticapp.tech` — do not redefine it in other vhosts
- Pattern: each site is a separate file proxying to a localhost port

## Docker Stacks

### Eidetic (`/srv/eidetic/docker-compose.prod.yml`, network: `eidetic`)
| Container | Image | Internal port | Host binding |
|---|---|---|---|
| eidetic_nginx | nginx:1.27-alpine | 80 | 127.0.0.1:8085 |
| eidetic_api | eidetic-prod-app | 9000 | none |
| eidetic_queue | eidetic-prod-queue | 9000 | none |
| eidetic_scheduler | eidetic-prod-scheduler | 9000 | none |
| eidetic_postgres | postgres:16-alpine | 5432 | none |
| eidetic_redis | redis:7-alpine | 6379 | none |
| eidetic_opensearch | opensearch:2 | 9200 | none |
| eidetic_opensearch_dashboards | opensearch-dashboards:2 | 5601 | none |

nginx vhost: `eideticapp.tech` → 127.0.0.1:8085 (SSL via Certbot)

### Docmost (`/srv/docmost/docker-compose.yml`, network: `docmost`)
| Container | Image | Internal port | Host binding |
|---|---|---|---|
| docmost_app | docmost/docmost:latest | 3000 | 127.0.0.1:3000 |
| docmost_postgres | postgres:18 | 5432 | none |
| docmost_redis | redis:8 | 6379 | none |

nginx vhost: `docs.eideticapp.tech` → 127.0.0.1:3000 (SSL pending DNS A record)
Postgres volume mount: `/var/lib/postgresql` (not `/data` — postgres:18 changed layout)
APP_SECRET stored in `/srv/docmost/docker-compose.yml`

## Port Assignments (host-bound)
| Port | Service |
|---|---|
| 22 | SSH |
| 80/443 | Host nginx (public) |
| 127.0.0.1:8085 | Eidetic nginx |
| 127.0.0.1:3000 | Docmost app |

## Notes
- File transfer to server: use `base64` encode/decode to avoid shell escaping issues with heredocs over SSH
- All Docker internal ports are NOT exposed to the host; only the specific localhost bindings above exist
