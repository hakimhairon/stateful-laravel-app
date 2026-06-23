# Stateful Laravel Application

A deliberately **stateful** Laravel application designed to demonstrate common patterns that prevent horizontal scaling on container platforms like AWS ECS.

## Purpose

This application is intended for analysis by **AWS Transform** (comprehensive codebase analysis) to identify modernization opportunities for making the application stateless and ECS-ready.

## Stateful Patterns Used

| Pattern | Location | Problem |
|---------|----------|---------|
| File-based sessions | `config/session.php` | Sessions tied to single server |
| Local file cache | `config/cache.php` | Cache not shared across containers |
| Local file uploads | `FileUploadController` | Files lost on container restart |
| Local report generation | `ReportController` | Reports accessible only on generating container |
| File-based locks | `LocalCacheService` | Locks don't work across instances |
| Local activity logging | `TrackUserActivity` middleware | Logs scattered across containers |
| Local scheduler state | `LocalSchedulerService` | Duplicate task execution |
| Sync queue driver | `config/queue.php` | No distributed job processing |

## Modernization Targets

For ECS deployment, AWS Transform should recommend:

- **Sessions**: File → Redis (ElastiCache) or DynamoDB
- **Cache**: File → Redis (ElastiCache)
- **File Storage**: Local → Amazon S3
- **Queue**: Sync → Amazon SQS
- **Logging**: File → CloudWatch Logs
- **Locks**: File → DynamoDB or Redis distributed locks
- **Scheduler**: Local file → ECS Scheduled Tasks with single-instance guarantee

## Running Analysis

```bash
atx custom def exec -n AWS/comprehensive-codebase-analysis -p .
```
