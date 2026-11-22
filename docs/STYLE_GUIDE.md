# Serene Smile UI Style Guide

## Scope

The current repository contains the administrator and authentication interfaces. The shared theme is designed so future patient and dentist-role pages can reuse the same tokens and components without introducing another visual system.

## Color tokens

| Purpose | Token | Value |
|---|---|---|
| Primary actions | `--primary` | `#168F87` |
| Primary hover | `--primary-dark` | `#0D6F69` |
| Page background | `--background` | `#F5F8F8` |
| Cards and forms | `--surface` | `#FFFFFF` |
| Borders | `--border` | `#DCE7E8` |
| Main text | `--text` | `#173042` |
| Muted text | `--text-muted` | `#667B89` |
| Success/approved | `--success` | `#147A58` |
| Warning/pending | `--warning` | `#94610B` |
| Error/cancelled | `--error` | `#B53442` |
| Info/completed | `--info` | `#256C9D` |

## Status map

- Pending: amber with clock icon
- Approved/Confirmed: green with check-circle icon
- Completed: blue with badge-check icon
- Rejected/Cancelled: red with x-circle icon
- Rescheduled: purple with calendar icon

Every badge includes icon, text, background, and border so meaning never depends on color alone.

## Icons

Lucide is the single icon set. Navigation uses `layout-dashboard`, `calendar-check`, `users`, `stethoscope`, `sparkles`, `clock-3`, `settings`, and `log-out`. Status icons are defined centrally in `status_badge()`.

## Spacing, radius, and shadows

- Spacing: 4, 8, 12, 16, 24, and 32 pixels
- Radius: 8, 12, 18, and 24 pixels
- Shadows: subtle, raised, and overlay levels (`--shadow-1` through `--shadow-3`)

## Components

- Primary button: default `button` or `.btn`
- Secondary button: `.btn.secondary`
- Destructive button: `.btn.danger`
- Compact action: `.btn.sm`
- Content surface: `.card`
- Metric tile: `.stat`
- Status label: `.badge` plus status class
- Feedback message: `.alert`, `.alert.error`, `.alert.warning`, or `.alert.info`
- Form layout: `.form-grid`; use `.full` for a full-width field
- Filters: `.filters`
- Tables: wrap in `.table-wrap`

## Motion

- Fast interaction: 150 ms
- Standard transition: 220 ms
- Page/toast entrance: 300 ms
- Animate only opacity and transform where possible
- `prefers-reduced-motion` disables nonessential motion

## Accessibility

- Maintain visible keyboard focus
- Keep semantic labels connected to inputs
- Use `aria-label` for icon-only controls
- Preserve 40px minimum action height and larger mobile tap areas
- Pair colors with text/icons
