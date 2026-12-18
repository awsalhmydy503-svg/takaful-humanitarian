# Database relationship map
```mermaid
erDiagram
    organizations ||--o{ users : has
    organizations ||--o{ organization_sectors : authorized
    sectors ||--o{ organization_sectors : classifies
    households ||--o{ persons : comprises
    households ||--o{ displacement_movements : records
    households ||--o{ needs : assessed
    persons o|--o{ needs : individual
    sectors ||--o{ needs : categorizes
    sectors ||--o{ intervention_types : defines
    organization_sectors ||--o{ projects : authorized
    intervention_types ||--o{ projects : uses
    projects ||--o{ assistance_events : delivers
    households ||--o{ assistance_events : recipient
    persons o|--o{ assistance_events : individual
    households ||--o{ review_requests : files
    users ||--o{ audit_logs : performs
```
