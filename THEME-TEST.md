# Theme test (temporary)

Look at this page in dark mode and in light mode.

## none (current)

```mermaid
---
title: none (current)
---
erDiagram
    user["User (user)"] {
        integer id PK "generated"
        string identifier UK
        string(50) role "enum UserRole"
        json params "nullable"
        string(100) google_id "nullable"
        integer git_hub_id "nullable"
        integer git_lab_id "nullable"
    }
    post { integer id PK }
    user ||--o{ post : "author / posts"
```

## dark

```mermaid
---
title: dark
config:
  theme: dark
---
erDiagram
    user["User (user)"] {
        integer id PK "generated"
        string identifier UK
        string(50) role "enum UserRole"
        json params "nullable"
        string(100) google_id "nullable"
        integer git_hub_id "nullable"
        integer git_lab_id "nullable"
    }
    post { integer id PK }
    user ||--o{ post : "author / posts"
```

## neutral

```mermaid
---
title: neutral
config:
  theme: neutral
---
erDiagram
    user["User (user)"] {
        integer id PK "generated"
        string identifier UK
        string(50) role "enum UserRole"
        json params "nullable"
        string(100) google_id "nullable"
        integer git_hub_id "nullable"
        integer git_lab_id "nullable"
    }
    post { integer id PK }
    user ||--o{ post : "author / posts"
```

## forest

```mermaid
---
title: forest
config:
  theme: forest
---
erDiagram
    user["User (user)"] {
        integer id PK "generated"
        string identifier UK
        string(50) role "enum UserRole"
        json params "nullable"
        string(100) google_id "nullable"
        integer git_hub_id "nullable"
        integer git_lab_id "nullable"
    }
    post { integer id PK }
    user ||--o{ post : "author / posts"
```

## base, dark grey

```mermaid
---
title: base, dark grey
config:
  theme: base
  themeVariables:
    darkMode: true
    background: '#0d1117'
    primaryColor: '#161b22'
    primaryTextColor: '#e6edf3'
    primaryBorderColor: '#30363d'
    lineColor: '#8b949e'
    textColor: '#e6edf3'
    tertiaryColor: '#21262d'
---
erDiagram
    user["User (user)"] {
        integer id PK "generated"
        string identifier UK
        string(50) role "enum UserRole"
        json params "nullable"
        string(100) google_id "nullable"
        integer git_hub_id "nullable"
        integer git_lab_id "nullable"
    }
    post { integer id PK }
    user ||--o{ post : "author / posts"
```

