# LOGISTI mobile application

Expo development-build application for customer and supplier workspaces. Push notifications require a physical device and an EAS project ID. Copy `.env.example` to `.env`, set the API to the development machine's LAN address, then link the project with EAS before requesting an Expo push token.

The Laravel API owns authentication policy, mobile feature flags, maintenance mode, minimum supported versions, latest versions and store URLs. EAS Update delivers compatible JavaScript and asset updates; mandatory native upgrades use the minimum-version policy.
