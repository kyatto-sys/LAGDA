# System Diagram

```mermaid
flowchart TD
    A[Camera Service] --> B[Object Detection Service]
    B --> C[Object Tracking Service]
    C --> D[Session Manager]
    D --> E[QR Listener]
    D --> F[Compliance Evaluator]
    D --> G[Evidence Capture]
    D --> H[API Client]
    D --> I[Buzzer Service]
```
