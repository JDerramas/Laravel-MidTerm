<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $doc === 'terms' ? 'Terms of Service' : 'Privacy Policy' }} | ICS Apparel and Merch Reservation System</title>
    <meta name="description" content="Privacy Policy, Data Privacy Act (RA 10173) notice, and Terms of Service for the ICS Apparel and Merch Reservation System of Navotas Polytechnic College.">
    <style>
        :root {
            --red: #b91c1c;
            --red-dark: #7f1d1d;
            --gold: #d4a017;
            --ink: #1f2937;
            --muted: #6b7280;
            --line: #e5e7eb;
            --paper: #ffffff;
            --bg: #f6f7fb;
            --soft: #fdf2f2;
        }
        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            margin: 0;
            background: var(--bg);
            color: var(--ink);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            font-size: 16px;
            line-height: 1.7;
        }
        a { color: var(--red-dark); }
        .site-header {
            background: #111827;
            color: #fff;
            border-bottom: 3px solid var(--red);
        }
        .wrap { width: 100%; max-width: 900px; margin: 0 auto; padding: 0 20px; }
        .header-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding-top: 14px;
            padding-bottom: 14px;
            flex-wrap: wrap;
        }
        .brand { display: flex; align-items: center; gap: 12px; text-decoration: none; color: #fff; }
        .brand-mark {
            width: 44px; height: 44px; border-radius: 12px;
            display: grid; place-items: center;
            background: linear-gradient(135deg, var(--gold), var(--red));
            font-weight: 800; font-size: 14px; letter-spacing: .5px;
            flex: 0 0 auto;
        }
        .brand-text { display: flex; flex-direction: column; line-height: 1.25; }
        .brand-text strong { font-size: 15px; }
        .brand-text small { color: #cbd5e1; font-size: 12px; }
        .tabs { display: flex; gap: 8px; flex-wrap: wrap; }
        .tabs a {
            color: #e5e7eb; text-decoration: none; font-size: 13px; font-weight: 600;
            padding: 7px 12px; border-radius: 999px; border: 1px solid #374151;
        }
        .tabs a:hover { background: #1f2937; }
        .tabs a.active { background: var(--red); border-color: var(--red); color: #fff; }
        main.wrap { padding-top: 34px; padding-bottom: 50px; }
        .doc-head { margin-bottom: 26px; }
        .eyebrow {
            margin: 0 0 6px; color: var(--red); font-weight: 800;
            font-size: 12px; letter-spacing: 1.4px; text-transform: uppercase;
        }
        h1 { margin: 0 0 8px; font-size: clamp(28px, 5vw, 38px); line-height: 1.2; letter-spacing: -.5px; }
        .meta { margin: 0 0 14px; color: var(--muted); font-size: 13px; }
        .lede { margin: 0; color: #374151; font-size: 16px; max-width: 760px; }
        .paper {
            background: var(--paper); border: 1px solid var(--line);
            border-radius: 16px; padding: 30px 32px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, .06);
        }
        @media (max-width: 640px) { .paper { padding: 22px 18px; border-radius: 12px; } }
        h2 {
            margin: 34px 0 10px; padding-top: 22px; border-top: 1px solid var(--line);
            font-size: 18px; line-height: 1.35; color: #111827;
        }
        h2:first-of-type { margin-top: 0; padding-top: 0; border-top: 0; }
        h3 { margin: 20px 0 6px; font-size: 15px; color: #111827; }
        p { margin: 0 0 12px; }
        ul, ol { margin: 0 0 14px; padding-left: 22px; }
        li { margin-bottom: 6px; }
        .callout {
            background: var(--soft); border: 1px solid #fecaca; border-left: 4px solid var(--red);
            border-radius: 10px; padding: 14px 16px; margin: 18px 0;
        }
        .callout p:last-child { margin-bottom: 0; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin: 14px 0 18px; }
        @media (max-width: 640px) { .grid { grid-template-columns: 1fr; } }
        .box { border: 1px solid var(--line); border-radius: 10px; padding: 14px 16px; background: #fafafa; }
        .box h3 { margin-top: 0; }
        .box p:last-child, .box ul:last-child { margin-bottom: 0; }
        .contact-card {
            margin-top: 26px; background: #111827; color: #e5e7eb;
            border-radius: 16px; padding: 24px 28px;
        }
        .contact-card h2 { color: #fff; border: 0; margin: 0 0 8px; padding: 0; font-size: 18px; }
        .contact-card p { margin: 0 0 6px; color: #cbd5e1; }
        .contact-card a { color: #fca5a5; }
        footer { border-top: 1px solid var(--line); color: var(--muted); font-size: 12px; }
        footer .wrap { padding-top: 18px; padding-bottom: 26px; display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
        @media print {
            body { background: #fff; }
            .site-header, .contact-card, footer { display: none; }
            .paper { border: 0; box-shadow: none; padding: 0; }
            main.wrap { padding: 0; }
        }
    </style>
</head>
<body>
    <header class="site-header">
        <div class="wrap header-inner">
            <a class="brand" href="/">
                <span class="brand-mark">ICS</span>
                <span class="brand-text">
                    <strong>Integrated Computer Society</strong>
                    <small>Navotas Polytechnic College</small>
                </span>
            </a>
            <nav class="tabs" aria-label="Legal pages">
                <a href="/privacy" class="{{ $doc === 'privacy' ? 'active' : '' }}">Privacy Policy</a>
                <a href="/terms" class="{{ $doc === 'terms' ? 'active' : '' }}">Terms of Service</a>
                <a href="/">Back to Store</a>
            </nav>
        </div>
    </header>

    <main class="wrap">
        <div class="doc-head">
            <p class="eyebrow">Legal &amp; Data Privacy</p>
            <h1>{{ $doc === 'terms' ? 'Terms of Service' : 'Privacy Policy' }}</h1>
            <p class="meta">Effective date: December 13, 2026 &middot; Version 1.0</p>
            <p class="lede">
                @if ($doc === 'terms')
                    These Terms govern your use of the ICS Apparel and Merch Reservation System, including reservations, payment verification, and pickup of official ICS merchandise.
                @else
                    This Policy explains how the Integrated Computer Society collects, uses, stores, and protects personal data through the ICS Apparel and Merch Reservation System, in accordance with the Data Privacy Act of 2012 (RA 10173).
                @endif
            </p>
        </div>

        <article class="paper">
            @if ($doc === 'terms')
                <h2>1. Acceptance of These Terms</h2>
                <p>By signing in with OnePass and using the ICS Apparel and Merch Reservation System (the &ldquo;System&rdquo;), you agree to these Terms of Service and to our Privacy Policy. If you do not agree, please do not use the System.</p>

                <h2>2. Eligibility</h2>
                <p>The System is available to enrolled students of Navotas Polytechnic College who have an active OnePass account. You must use your own OnePass identity. Sharing an account, impersonating another student, or using another person&rsquo;s student ID is prohibited.</p>

                <h2>3. Reservations and Orders</h2>
                <ul>
                    <li>Placing a reservation does not automatically confirm your payment.</li>
                    <li>An order is confirmed only after an authorized ICS officer verifies the payment reference and proof of payment.</li>
                    <li>Stock, sizes, and availability are subject to change and are confirmed by authorized officers.</li>
                    <li>Prices, designs, and pickup schedules may change with proper notice.</li>
                </ul>

                <h2>4. Payment and Proof of Payment</h2>
                <p>You are responsible for submitting an accurate payment reference number and a valid proof of payment. Fake, duplicated, edited, or reused receipts may result in cancellation of the order, suspension of your account, and referral to the school for appropriate action.</p>
                <div class="callout">
                    <p><strong>Important:</strong> A reservation is not a confirmed sale. The ICS reserves the right to cancel an order if payment cannot be verified or if the selected item is no longer available.</p>
                </div>

                <h2>5. Pickup</h2>
                <p>You must present the required proof of identity and order details during pickup. Orders that are not claimed within the announced period may be cancelled or released to other members, subject to the rules of the organization.</p>

                <h2>6. Acceptable Use</h2>
                <p>You agree not to:</p>
                <ul>
                    <li>Submit false information or fraudulent payment proof.</li>
                    <li>Attempt to access another student&rsquo;s account, data, or reservation.</li>
                    <li>Interfere with the System, its servers, or its security controls.</li>
                    <li>Use the System for any unlawful purpose or in violation of school policies.</li>
                </ul>

                <h2>7. Account Suspension and Moderation</h2>
                <p>The organization may suspend, restrict, or ban an account for violations of these Terms, suspected fraud, abuse, or security concerns. Moderation actions are recorded for accountability and are subject to the applicable rules and due process of the school.</p>

                <h2>8. Availability of the Service</h2>
                <p>The System depends on OnePass for identity and on hosting and database providers for availability. The organization does not guarantee uninterrupted service and may perform maintenance, updates, or emergency fixes without prior notice.</p>

                <h2>9. Limitation of Liability</h2>
                <p>To the extent permitted by law, the organization is not liable for delays or losses caused by events beyond its reasonable control, including provider outages, network failures, force majeure, or unauthorized access that is not due to its negligence.</p>

                <h2>10. Changes to These Terms</h2>
                <p>We may update these Terms to reflect changes in the service, school policies, or the law. The updated version will be posted on this page with a new effective date. Continued use of the System after an update means you accept the revised Terms.</p>

                <h2>11. Contact</h2>
                <p>For questions about these Terms, contact the Integrated Computer Society at <a href="mailto:jderramas251505@navotaspolytechniccollege.edu.ph">jderramas251505@navotaspolytechniccollege.edu.ph</a>.</p>
            @else
                <h2>1. About This Policy</h2>
                <p>This Privacy Policy explains how the Integrated Computer Society (ICS) collects, uses, stores, and protects personal data through the ICS Apparel and Merch Reservation System (the &ldquo;System&rdquo;). We comply with Republic Act No. 10173, the Data Privacy Act of 2012, its Implementing Rules and Regulations, and the issuances of the National Privacy Commission (NPC).</p>

                <h2>2. Who We Are</h2>
                <p>The System is operated by the Integrated Computer Society, a student organization under the Institute of Computer Studies of Navotas Polytechnic College. The organization is the personal information controller for the data processed through the System.</p>
                <p>For privacy concerns, contact our Data Protection Officer at <a href="mailto:jderramas251505@navotaspolytechniccollege.edu.ph">jderramas251505@navotaspolytechniccollege.edu.ph</a>.</p>

                <h2>3. Information We Collect</h2>
                <p>We collect only the information needed to operate the merchandise reservation and pickup service.</p>
                <h3>a. Identity data received from OnePass</h3>
                <ul>
                    <li>Full name</li>
                    <li>Student ID</li>
                    <li>School email address</li>
                    <li>Profile photo or avatar URL</li>
                    <li>Department, section, and year level, when provided by OnePass</li>
                </ul>
                <h3>b. Reservation and order data</h3>
                <ul>
                    <li>Items, sizes, quantities, and total amount</li>
                    <li>Reservation status, pickup status, and timestamps</li>
                    <li>Payment reference number and the proof of payment image you submit</li>
                </ul>
                <h3>c. Support and communication data</h3>
                <ul>
                    <li>Messages you send through the support or chat feature</li>
                </ul>
                <h3>d. Technical and security data</h3>
                <ul>
                    <li>Session identifiers and approximate IP address</li>
                    <li>Administrative activity logs, such as the officer account that approved, cancelled, or released an order</li>
                </ul>
                <div class="callout">
                    <p><strong>We do not collect your OnePass password.</strong> Authentication is handled entirely by OnePass. The System receives only the identity information you authorize OnePass to share.</p>
                </div>

                <h2>4. How We Use Your Information</h2>
                <p>We use personal data only for the following purposes:</p>
                <ul>
                    <li>To verify that you are an enrolled student through OnePass</li>
                    <li>To create and maintain your student record in the System</li>
                    <li>To process, verify, and release merchandise reservations</li>
                    <li>To match your payment reference and proof of payment to your order</li>
                    <li>To prevent duplicate accounts, fraudulent receipts, and abuse</li>
                    <li>To provide support and respond to your inquiries</li>
                    <li>To maintain audit logs for accountability and dispute resolution</li>
                    <li>To comply with legal and organizational record-keeping requirements</li>
                </ul>
                <p>We do not use your data for advertising, profiling, automated decision-making, or any purpose unrelated to the service.</p>

                <h2>5. Legal Basis for Processing</h2>
                <p>We process personal data based on:</p>
                <ul>
                    <li>Your consent, given when you sign in with OnePass and use the System</li>
                    <li>The performance of the reservation and pickup service you requested</li>
                    <li>The legitimate interests of the organization in preventing fraud, protecting members, and maintaining accurate financial records</li>
                    <li>Compliance with applicable laws and school policies</li>
                </ul>

                <h2>6. Sharing and Disclosure</h2>
                <p>We do not sell, rent, trade, or share personal data with third parties for marketing or advertising.</p>
                <p>Personal data may be accessed only by authorized ICS officers and administrators who need it to process reservations, verify payments, release orders, or investigate abuse.</p>
                <p>We may disclose data when required by law, by a competent authority, or by the school, and only to the extent required.</p>
                <p>OnePass processes identity data under its own privacy policy. Please review the OnePass privacy notices for information about its processing.</p>

                <h2>7. Data Retention</h2>
                <p>We keep personal data only for as long as necessary for the purposes described in this Policy:</p>
                <ul>
                    <li>Active student and reservation records are kept while your account is active and while an order is pending, paid, or subject to pickup.</li>
                    <li>Completed reservation and payment records are kept for the current academic year or for the period needed for financial accountability, audit, and dispute resolution.</li>
                    <li>Administrative activity logs are automatically pruned to a limited recent history.</li>
                    <li>Support messages are kept until the concern is resolved and for a reasonable period for quality and audit purposes.</li>
                </ul>
                <p>When data is no longer needed, we delete it or anonymize it in a way that prevents identification.</p>

                <h2>8. Security Measures</h2>
                <p>We use reasonable organizational, physical, and technical safeguards, including:</p>
                <ul>
                    <li>OAuth 2.0 with PKCE for OnePass sign-in, with no local password store</li>
                    <li>Signed sessions with HTTP-only cookies</li>
                    <li>CSRF protection on state-changing requests</li>
                    <li>Role-based access control for administrators and officers</li>
                    <li>Server-side validation of reservations, payments, and uploaded proof</li>
                    <li>HTTPS when the System is deployed in production</li>
                    <li>Limited access to personal data on a need-to-know basis</li>
                </ul>
                <p>No system is completely secure. If you believe your data has been compromised, contact the Data Protection Officer immediately.</p>

                <h2>9. Your Rights Under RA 10173</h2>
                <p>Subject to the requirements of the Data Privacy Act, you have the right to:</p>
                <ul>
                    <li>Be informed about how your personal data is processed</li>
                    <li>Access your personal data held by the organization</li>
                    <li>Correct inaccurate or incomplete personal data</li>
                    <li>Object to or withdraw consent to processing, where applicable</li>
                    <li>Request erasure or blocking of your personal data</li>
                    <li>Request data portability, where applicable</li>
                    <li>File a complaint with the National Privacy Commission</li>
                    <li>Seek compensation for damages under applicable law</li>
                </ul>
                <p>To exercise these rights, email the Data Protection Officer at <a href="mailto:jderramas251505@navotaspolytechniccollege.edu.ph">jderramas251505@navotaspolytechniccollege.edu.ph</a>. We may ask for reasonable proof of identity before acting on a request. We will respond within a reasonable period and in accordance with the Data Privacy Act.</p>
                <p>Some records may be retained when required for financial accountability, audit, or legal claims. In those cases, we will limit processing and, where possible, anonymize your identifiers.</p>

                <h2>10. Cookies and Sessions</h2>
                <p>The System uses session cookies to keep you signed in and to protect forms against CSRF attacks. These cookies are necessary for the service and are not used for advertising or cross-site tracking.</p>

                <h2>11. Minors</h2>
                <p>The System is intended for enrolled college students. If you are a minor, please use the System only with the appropriate consent of your parent or guardian and your school.</p>

                <h2>12. Changes to This Policy</h2>
                <p>We may update this Policy to reflect changes in the System, school policies, or the law. The updated version will be posted on this page with a new effective date.</p>

                <h2>13. Contact</h2>
                <p>Data Protection Officer<br>
                Integrated Computer Society<br>
                Institute of Computer Studies, Navotas Polytechnic College<br>
                Navotas City, Metro Manila, Philippines<br>
                Email: <a href="mailto:jderramas251505@navotaspolytechniccollege.edu.ph">jderramas251505@navotaspolytechniccollege.edu.ph</a></p>
            @endif
        </article>

        <section class="contact-card">
            <h2>Questions or data privacy requests?</h2>
            <p>Contact the ICS Data Protection Officer for access, correction, or deletion requests.</p>
            <p>Email: <a href="mailto:jderramas251505@navotaspolytechniccollege.edu.ph">jderramas251505@navotaspolytechniccollege.edu.ph</a></p>
            <p>You may also file a complaint with the National Privacy Commission at <a href="https://privacy.gov.ph" target="_blank" rel="noopener">privacy.gov.ph</a>.</p>
        </section>
    </main>

    <footer>
        <div class="wrap">
            <span>&copy; {{ date('Y') }} Integrated Computer Society &middot; Navotas Polytechnic College</span>
            <span>ICS Apparel and Merch Reservation System</span>
        </div>
    </footer>
</body>
</html>