# Database overview

Main tables and how they connect. Key columns only.

```mermaid
erDiagram
    CLIENTS ||--o{ BRANDS : has
    CLIENTS ||--o{ PROJECTS : has
    CLIENTS ||--o{ ASSETS : owns
    BRANDS ||--o{ PROJECTS : groups
    PROJECTS ||--o{ ASSETS : contains
    ASSETS ||--o{ ASSET_VERSIONS : "version history"
    ASSETS ||--o{ ASSET_ACTIVITIES : "audit trail"
    ASSETS }o--o{ TAGS : "asset_tag"
    PROJECTS }o--o{ USERS : "project_user (designers)"
    BRANDS }o--o{ USERS : "brand_user (client reps, API developers)"
    USERS ||--o{ ASSETS : "designer (user_id)"
    USERS |o--o{ CLIENTS : "account_manager_id"
    USERS |o--o{ PROJECTS : "account_manager_id"

    CLIENTS {
        bigint id PK
        string name UK
        bigint account_manager_id FK
    }
    BRANDS {
        bigint id PK
        bigint client_id FK
        string name "unique per client"
    }
    PROJECTS {
        bigint id PK
        bigint client_id FK
        bigint brand_id FK
        bigint account_manager_id FK
    }
    ASSETS {
        bigint id PK
        bigint client_id FK
        bigint project_id FK
        bigint user_id FK
        bigint current_version_id FK
        timestamp archived_at
    }
    ASSET_VERSIONS {
        bigint id PK
        bigint asset_id FK
        int version "unique per asset"
        string status
        timestamp expires_at
        text usage_rights
    }
    TAGS {
        bigint id PK
        string name UK
        string type
    }
    USERS {
        bigint id PK
        string role
        bigint client_id FK
        boolean is_active
    }
```

## Advanced relationships

- **Many-to-Many:** `assets` and `tags` through the `asset_tag` pivot (`Asset::tags()`, `Tag::assets()`).
- **Has-Many-Through:** `Client::assets()` reaches assets through `projects` (Client, Project, Asset).

## Who can see which assets (`Asset::visibleTo`)

| Role | Sees |
|---|---|
| Administrator | All assets |
| Account manager | Assets in projects they manage (or in their clients' projects with no project manager) |
| Lead designer | Assets in projects they are assigned to |
| Client representative | Approved, unexpired assets of brands they are assigned to |
| API developer | Same as a client representative, through the API only |
| Pending | Nothing |

## Version rules

An asset points to its **current approved version** through `current_version_id`. Newer versions stay in draft or review until approved, so clients and the API keep receiving the last approved file. Expired or archived assets are not distributed.
