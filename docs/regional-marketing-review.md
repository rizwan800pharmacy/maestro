# Regional marketing: existing architecture review

This review concerns the isolated Maestro deployment. It does not alter LOGISTI.

## Existing workflow

- `MarketingCampaignController` stores campaign and attribution details in `marketing_campaigns`; campaign-linked lead forms use `marketing_forms.campaign_id`. Campaigns do not currently own social posts or regional variations.
- `SocialPublishingController` creates social posts and per-account `social_post_variants`, approves them, and publishes immediately or schedules the parent post. The database currently permits only one variant per post/account. Attempts and provider responses are stored in `social_publish_attempts`.
- `ScheduledSocialPublisher` claims scheduled parent posts and publishes their variants through the same `MetaGraphPublisher` used by immediate publishing. The parent has one scheduled time; variants do not have individual schedules.
- `MetaGraphPublisher` resolves server-side credentials, publishes Facebook text/link posts through `/feed`, Facebook image posts through `/photos`, and Instagram image posts through media-container creation and publishing. The configured Maestro Graph version is v27.0. Existing code does not implement video publishing in this service.
- Social accounts currently store provider, name, account ID, credential reference and status. OAuth credentials remain server-side. Campaign and account management use the existing organization permissions.
- Marketing draft-generation endpoints and an Ollama integration already exist and should be reused. Generated text must remain a draft until approved.

## Meta constraints verified

Meta's [Page Feed publishing documentation](https://developers.facebook.com/docs/graph-api/reference/page/feed/) describes `targeting` as an audience restriction and `feed_targeting` as a delivery preference; the latter does not prevent other audiences from seeing a post. Its publishing schema documents `geo_locations` under both, and `locales` under feed targeting. The [Page Photos v27 documentation](https://developers.facebook.com/docs/graph-api/reference/page/photos/) also lists targeting and geographic fields for photo publishing. Actual Page permissions and behavior still require verification. City and locale options require valid Meta lookup IDs and are not yet implemented here.

Instagram organic publishing has no equivalent country restriction in the existing integration. Account geography is an operational choice, not a visibility restriction. Require confirmation for regional Instagram content and preserve that confirmation for scheduled jobs.

## Changes required before enabling regional publishing

1. Add an extensible market catalogue, campaign-to-market relationships, market/language content variations and per-variant publishing metadata without changing existing campaign or post records. Preserve currency, timezone, media, landing page and schedules per variation.
2. Extend connected accounts with market assignments and defaults using the current permissions and credentials. Suggestions must not imply geographic restriction.
3. Introduce an explicit, validated distinction between Facebook audience restrictions and feed preferences. Ensure unsupported post types, malformed targeting and unknown Graph capabilities fail closed for both immediate and scheduled publishing; never drop a requested restriction. Record a sanitized request configuration, response and errors.
4. Carry Instagram's worldwide-visibility acknowledgement through approval and scheduling, invalidate it when relevant content/account/market changes, and enforce it in the server-side publishing service.
5. Add responsive campaign editors, Arabic RTL content and previews, duplication and AI assistance using existing components and services. Any edits to approved content must require fresh approval.
6. Add focused tests for legacy campaigns and posts, multiple regions/languages, role access, immediate and scheduled safety checks, Meta error handling, acknowledgement invalidation and duplicate-publish prevention. Verify all changes in an isolated environment before deployment.
