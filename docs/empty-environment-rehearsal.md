# Test the full flow from an empty environment

The temporary Hostinger deployment still uses a test database and simulated clinical and payment integrations. The patient UI does not depend on that database containing any consultations or coverage records. Do not reset the existing team database for this rehearsal.

1. In a disposable, non-public environment with its own database and key, migrate an empty database with php artisan migrate. Do not run db:seed or reuse the Hostinger staging initializer, which deliberately loads demo records.
2. Configure an approved test mail transport. Provision the first administrator with php artisan sinichi:create-admin from a trusted console, then complete email verification, MFA and onboarding.
3. Sign up a fresh patient and verify the email, choose a new password, and complete the profile with synthetic information. History and Coverage should be empty until used. Complete a separate password-reset round trip.
4. Invite and review a clinician, then post their first shift. Verify the clinician is listed only after review and scheduling, and matched only while online during an active shift.
5. Test Details → Matching → Join. Include cancellation, no capacity, shift expiry, authorization expiry, and a dropped call. Use simulated payment and synthetic records. Test two physical devices on different networks with a dedicated TURN service.

Before opening a clinical deployment, follow [the security launch gate](security-launch-checklist.md). The present Hostinger mail transport does not deliver; opening public registration alone would strand patients at verification. Before removing the clinical boundary, confirm named clinic and privacy owners, evidence retention and incident controls, consent and emergency handling, real relay-only connectivity, and an approved payment integration with verified charge events. Keep separate keys, databases, configuration, and access for test and clinical environments. Do not copy the test fixture database into a clinical deployment.
