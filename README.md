# Sistema de Inventario Cloud - Proyecto Final

- **Materia:** Infraestructura de Servicios (2026B)
- **Docente:** MTI. Elias Rodriguez Rodriguez
- **Alumno:** Juan Jesus Ramos Rueda (7 Grado, Grupo B)

## Arquitectura
Aplicacion web en PHP 8.2 (Apache) conectada a PostgreSQL 15 mediante Docker Compose.

## Despliegue
1. git clone https://github.com/juanjesusramos69-sys/sistema-inventario-cloud.git
2. cp .env.example .env
3. docker compose up -d --build

## Respaldo y Restauracion
- Respaldo: docker exec -t db_postgres_infra pg_dump -U admin_infra inventario_db > backups/respaldo_inventario.sql
- Restauracion: Get-Content backups/respaldo_inventario.sql | docker exec -i db_postgres_infra psql -U admin_infra -d inventario_db
