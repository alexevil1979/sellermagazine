<?php

return [
    'effective_date' => '2026-12-23',
    'site_label' => 'Official Website',
    'doc_links_title' => 'Legal Documents',
    'print_pdf' => 'Print / Save PDF',
    'operator_title' => 'Official Operator & Support Contacts',
    'operator_text' => ':brand (:url) is an independent international online storefront for official digital activation codes, wallet vouchers, subscriptions, and travel eSIM plans. We do not sell third-party/shared accounts and do not issue or sell virtual bank/payment cards (Visa/Mastercard/VCC).',

    'terms_title' => 'Public Offer & Terms of Sale',
    'terms_intro' => 'This Public Offer (User Agreement & Terms of Sale, "Offer") governs the remote sale of digital goods on :url, operated by the independent international digital platform :brand ("Seller"), to any legally capable individual ("Buyer" or "User"). Together — the "Parties", individually — a "Party". If you do not accept this Offer in whole or in part, do not use the Website or place orders. Placing and paying for an Order constitutes full and unconditional acceptance of this Offer, the Privacy Policy, and the Refund Policy.',
    'terms_sections' => [
        [
            'title' => '1. Independent Reseller Status & USD Pricing',
            'paragraphs' => [
                '1.1. Key definitions used in this Offer:',
            ],
            'bullets' => [
                'Website — the web resource :url (including all localized versions and the official Telegram Bot / Mini App);',
                'Seller (Operator) — the independent international e-commerce platform :brand;',
                'User (Buyer) — a legally capable individual browsing the Website or purchasing Digital Goods for personal non-commercial use;',
                'Customer Account — the Buyer\'s personal cabinet on the Website for order history, support tickets, and revealed codes;',
                'Registration — voluntary creation of an account (or guest checkout using a verified email and private order link);',
                'Order — an electronic purchase request assigned a unique order number;',
                'Transaction — the technical process of initiating and server-verifying payment for an Order;',
                'Payment Provider — the external gateway (FKWallet.io / FreeKassa), which is not a party to the underlying sale;',
                'Digital Goods — unique electronic activation codes, gift card vouchers, game keys, direct public-ID top-ups, subscriptions, or eSIM profiles;',
                'Acceptance — unconditional agreement to this Offer by placing/paying for an Order or using Website services.',
            ],
        ],
        [
            'title' => '2. Subject of Agreement & Assortment of Digital Goods',
            'paragraphs' => [
                '2.1. The Seller agrees to deliver the selected Digital Good in valid, unused condition, and the Buyer agrees to pay the USD price shown at checkout.',
                '2.2. :brand is an independent reseller and is NOT affiliated with or an official store of Sony Interactive Entertainment, Valve (Steam), Microsoft (Xbox), Nintendo, Apple, Google, Roblox, Riot Games, Netflix, or any other publisher. All prices are denominated in USD. We do NOT sell shared/third-party accounts, never request account passwords, and do NOT issue or sell virtual or physical bank cards (Visa, Mastercard, VCC).',
                '2.3. Eligible catalog categories:',
            ],
            'bullets' => [
                'gaming and digital gift cards / wallet top-ups (PlayStation Store / PSN, Steam, Xbox, Nintendo eShop, Apple App Store / iTunes, Google Play, Roblox, Razer Gold, Amazon, EA, Twitch, Battle.net, Netflix, and others);',
                'official digital game activation keys and automated Steam Gifts;',
                'digital subscriptions and direct public-ID top-ups (Telegram Premium, ChatGPT, game UID top-ups);',
                'travel and regional mobile data eSIM packages (digital QR / SM-DP+).',
            ],
        ],
        [
            'title' => '3. Customer Account, Registration & Ordering Procedure',
            'paragraphs' => [
                '3.1. Orders may be placed via a registered Customer Account or guest checkout with a valid email address. Account passwords and private order access links are strictly confidential; the Buyer is responsible for keeping them secure.',
                '3.2. Before checkout, the Buyer verifies denomination, USD price, delivery mode, and activation region, and accurately enters any required delivery inputs (e.g., Steam profile link, game UID, or public @username).',
                '3.3. The Seller is not liable for fulfillment sent to an incorrect email, @username, UID, or profile URL supplied by the Buyer.',
            ],
        ],
        [
            'title' => '4. Pricing, USD Currency & Payment Verification',
            'paragraphs' => [
                '4.1. Prices on the Website are quoted in United States Dollars (USD) and exclude external bank fees, payment-system fees, or FX conversion rates.',
                '4.2. Payments are processed via external gateways FKWallet.io and/or FreeKassa. :brand never collects, processes, or stores raw bank card numbers (PAN), expiration dates, or CVV/CVC codes.',
                '4.3. Orders become Paid exclusively after cryptographic server-to-server webhook/callback verification (signature and allowed gateway IP check). Client browser redirects never confirm payment.',
                '4.4. Every payment carries a unique order number and idempotency key to prevent duplicate charges or repeated fulfillment.',
            ],
        ],
        [
            'title' => '5. Digital Delivery Modes & Timeframes',
            'paragraphs' => [
                '5.1. Upon verified payment, fulfillment runs according to the mode displayed on the product card via Customer Account, private order link, Email, and/or Telegram:',
            ],
            'bullets' => [
                'Mode A (Automated AES-256 Vault) — automatic allocation, typically within 1–5 minutes;',
                'Mode API (Automated Supplier Fulfillment) — automated voucher or direct top-up via API, typically within 1–15 minutes;',
                'Mode B (Manual Operator Fulfillment) — support review and delivery within 15 minutes to 24 hours.',
            ],
        ],
        [
            'title' => '6. Regional Restrictions, Activation Rules & eSIM Compatibility',
            'paragraphs' => [
                '6.1. Digital vouchers and keys are region-locked by publishers (US, TR, EU, UK, JP, KZ, RU, CIS, Global). The Buyer must confirm account country and currency match the product card before paying.',
                '6.2. For travel eSIM plans, the Buyer must verify the smartphone supports eSIM (shows an EID via *#06#) and is carrier-unlocked. Each QR profile binds to one device only.',
                '6.3. All digital items are redeemed directly by the Buyer on their own personal account.',
            ],
        ],
        [
            'title' => '7. Rights and Obligations of the Parties',
            'paragraphs' => [
                '7.1. The Seller reserves the right to:',
            ],
            'bullets' => [
                'perform scheduled and emergency technical maintenance on the Website;',
                'temporarily suspend services to resolve outages or protect against unauthorized access;',
                'place Orders into MANUAL_REVIEW or restrict access when fraud, inaccurate data, payment-system rule violations, or security threats are suspected;',
                'request verification details for disputed transactions or refund claims;',
                'collect and process technical and personal data required to execute this Offer and protect security.',
            ],
        ],
        [
            'title' => '8. Personal Data & Confidentiality',
            'paragraphs' => [
                '8.1. By accepting this Offer, the Buyer consents to processing personal and technical data (excluding bank card numbers/CVV) for order fulfillment, support, and fraud prevention under the Privacy Policy at :url.',
                '8.2. When submitting third-party recipient data (e.g., gift @username or email), the Buyer warrants lawful authorization.',
                '8.3. Buyer obligations: provide accurate data; safeguard passwords and private order links; refrain from illegal activity; comply with security requirements and never tamper with Website software.',
            ],
        ],
        [
            'title' => '9. Refunds, Order Cancellation & Defect Claims',
            'paragraphs' => [
                '9.1. Refunds are governed by the Refund Policy at :url, incorporated into this Offer.',
                '9.2. Full (100%) refunds apply prior to code reveal, upon technical impossibility of delivery, or for codes proven invalid prior to delivery.',
                '9.3. Valid revealed digital codes (or completed direct top-ups to the submitted ID) are non-refundable for wrong region, denomination, device incompatibility, or change of mind.',
                '9.4. Defect claims must be filed within 72 hours of delivery (3 business days review; 3–10 business days payout).',
            ],
        ],
        [
            'title' => '10. Execution, Amendment, Term & Termination',
            'paragraphs' => [
                '10.1. This Offer is executed as a contract of adhesion and remains valid indefinitely from Acceptance. Both Parties confirm legal capacity to enter into this agreement.',
                '10.2. The Seller may unilaterally update this Offer by publishing a revised edition with an updated Effective Date at :url. Continued use signifies acceptance; changes do not retroactively affect previously paid Orders.',
                '10.3. The Seller may suspend/terminate access with notice upon material breach. The User may close their account with at least 10 calendar days\' notice upon fulfilling all open obligations.',
            ],
        ],
        [
            'title' => '11. Limitation of Liability, Force Majeure & Intellectual Property',
            'paragraphs' => [
                '11.1. The Seller\'s total liability for any Order is strictly limited to the amount paid for that Transaction.',
                '11.2. The Seller is not liable for losses outside its control: Buyer hardware/network failures, malware, mistyped inputs, third-party actions, publisher account bans/sanctions, or force majeure events.',
                '11.3. All trademarks and logos (PlayStation, Steam, Xbox, Nintendo, Apple, Google Play, Roblox, etc.) belong exclusively to their owners and are used solely for product identification.',
            ],
        ],
        [
            'title' => '12. Dispute Resolution, Notices & Support Contacts',
            'paragraphs' => [
                '12.1. Prior to filing a dispute or chargeback with a bank or payment gateway, the Buyer agrees to submit a support inquiry with the order number, email, and issue summary (first response up to 24 hours; resolution 3–10 business days).',
                '12.2. Notices: official notices are delivered via publication on :url, Email, or official Telegram and are deemed received 24 hours after dispatch.',
                '12.3. Official :brand contacts: Email — :email; Telegram — :telegram; Ticket Desk & Order Lookup — :url. © :brand. All rights reserved.',
            ],
        ],
    ],

    'privacy_title' => 'Personal Data Processing & Privacy Policy',
    'privacy_intro' => 'This Privacy Policy ("Policy") is prepared in line with applicable personal data protection laws (including principles of Federal Law No. 152-FZ "On Personal Data" and international GDPR standards) and defines data processing procedures and security safeguards applied by :brand ("Operator", website :url).',
    'privacy_sections' => [
        [
            'title' => '1. General Provisions & Scope',
            'paragraphs' => [
                '1.1. The Operator prioritizes protecting individual privacy, personal autonomy, and confidentiality when processing personal data.',
                '1.2. This Policy applies to all information received from visitors and customers of :url, the Customer Account, order lookup, support tickets, and the official Telegram Bot / Mini App.',
                '1.3. External websites and payment gateways linked from the Website (FKWallet.io, FreeKassa, Steam, PlayStation, Apple, etc.) are governed by their own independent privacy policies.',
            ],
        ],
        [
            'title' => '2. Encryption & Storage Security',
            'paragraphs' => [
                '2.1. All data exchanged with :brand servers is encrypted in transit via HTTPS / TLS.',
                '2.2. Digital activation codes are encrypted at rest with AES-256 and deduplicated via HMAC-SHA256. Plaintext keys never appear in server logs, analytics, or public APIs.',
                '2.3. Staff CRM access enforces strict RBAC permissions and mandatory TOTP two-factor authentication (2FA). Every key reveal and status change is recorded in an immutable audit log.',
                '2.4. Payments are processed externally via FKWallet.io / FreeKassa. :brand never collects or stores full bank card numbers (PAN), expiration dates, or CVV/CVC codes.',
            ],
        ],
        [
            'title' => '3. Key Terms & Definitions',
            'paragraphs' => [
                '3.1. Definitions used in this Policy:',
            ],
            'bullets' => [
                'Automated Processing — processing of personal data using computing equipment;',
                'Blocking — temporary suspension of processing (except where required to update inaccurate data);',
                'Website — the web platform, software, and databases accessible at :url;',
                'Personal Data Information System — databases holding personal data together with the IT tools processing them;',
                'Anonymization — actions preventing identification of a specific User without supplementary information;',
                'Processing — any operation performed on data (collection, recording, systematization, accumulation, storage, updating, retrieval, use, transfer, anonymization, blocking, deletion, destruction);',
                'Operator — the :brand platform administration organizing processing and determining purposes;',
                'Personal Data — any information relating directly or indirectly to an identified or identifiable User of :url;',
                'User — any visitor, buyer, or Telegram Bot/Mini App user of :url;',
                'Provision — disclosure of data to specific parties (e.g., payment gateways or fulfillment APIs);',
                'Dissemination — disclosure to an indefinite public (never performed without separate explicit consent);',
                'Cross-Border Transfer — transfer of data to a foreign state, organization, or authority;',
                'Destruction — irreversible erasure of data so it cannot be restored.',
            ],
        ],
        [
            'title' => '4. Rights and Obligations of the Operator',
            'paragraphs' => [
                '4.1. The Operator may collect accurate data required to execute orders, retain records where legally mandated despite consent withdrawal (accounting/dispute defense), and determine appropriate security safeguards.',
                '4.2. The Operator shall:',
            ],
            'bullets' => [
                'provide Users upon request with details regarding processing of their personal data;',
                'process data strictly in compliance with applicable laws;',
                'respond to data subject requests within statutory/stated timeframes;',
                'maintain unrestricted public access to this Policy at :url;',
                'implement legal, organizational, and technical safeguards against unauthorized access, loss, alteration, or disclosure;',
                'cease processing and destroy data once purposes are fulfilled, consent is withdrawn (absent legal retention grounds), or unlawful processing is identified.',
            ],
        ],
        [
            'title' => '5. Rights and Obligations of Data Subjects',
            'paragraphs' => [
                '5.1. Users have the right to:',
            ],
            'bullets' => [
                'obtain information regarding processing of their own personal data;',
                'request correction, blocking, or destruction of incomplete, outdated, inaccurate, or unnecessary data;',
                'require prior consent for marketing processing and opt out at any time;',
                'withdraw consent to personal data processing;',
                'appeal unlawful processing to a competent supervisory authority or court.',
            ],
        ],
        [
            'title' => '6. Categories of Personal & Technical Data Processed',
            'paragraphs' => [
                '6.1. Categories processed by :brand:',
            ],
            'bullets' => [
                'Contact data: name or alias, email address, optional Telegram @username and Telegram User ID;',
                'Order & delivery data: order number, SKU, region, denomination, USD total, status history, and required delivery inputs (Steam URL, UID, @username);',
                'Payment metadata: gateway transaction ID, amount, currency, fee (if provided), timestamp, and status (no card PAN/CVV);',
                'Technical & anonymized data: IP address, User-Agent, locale, cookies, and anti-fraud/security logs.',
            ],
        ],
        [
            'title' => '7. Principles of Data Processing',
            'paragraphs' => [
                '7.1. Processing is lawful, fair, and strictly limited to specific, predetermined, legitimate purposes.',
                '7.2. Databases serving incompatible purposes are never merged, and collected data is strictly minimized.',
                '7.3. Data is kept accurate, relevant, and stored no longer than required for stated purposes or legal/contractual retention.',
            ],
        ],
        [
            'title' => '8. Purposes of Data Processing',
            'paragraphs' => [
                '8.1. Purposes include: concluding and performing digital sales contracts; granting access to :url, Customer Account, and order delivery; sending Email/Telegram status updates; preventing fraud and chargebacks; accounting and compliance.',
                '8.2. Users may opt out of non-essential promotional notices anytime by emailing :email with subject "Opt out of notifications".',
                '8.3. :brand does NOT process special categories of sensitive data (race, political opinions, religion, health, or biometrics).',
            ],
        ],
        [
            'title' => '9. Legal Basis & Conditions of Processing',
            'paragraphs' => [
                '9.1. Legal bases include contracts (this Offer) with the Buyer, applicable data protection legislation, and voluntary user consent.',
                '9.2. Submitting forms on :url, placing an order, or contacting :email / :telegram constitutes free and informed consent to this Policy.',
                '9.3. Anonymized site-usage data is processed only where enabled by the User\'s browser cookie and JavaScript settings.',
            ],
        ],
        [
            'title' => '10. Cookies, Local Storage & Analytics',
            'paragraphs' => [
                '10.1. Strictly necessary cookies sustain authenticated sessions, CSRF protection, and chosen interface locale.',
                '10.2. Where analytics tools (such as Google Analytics) are enabled, anonymized telemetry helps monitor uptime and improve usability.',
                '10.3. Users may disable cookies in browser settings; disabling essential cookies may impair cart, checkout, or login.',
            ],
        ],
        [
            'title' => '11. Collection, Storage, Updates, Withdrawal & Third-Party Sharing',
            'paragraphs' => [
                '11.1. :brand never sells or rents personal data for advertising. Limited need-to-know sharing covers FKWallet.io/FreeKassa gateways, wholesale API fulfillment partners (delivery IDs only), SMTP/Telegram notification services, Cloudflare WAF/DDoS, and lawful authority requests.',
                '11.2. Data updates: email :email with subject "Personal data update".',
                '11.3. Consent withdrawal: email :email with subject "Withdrawal of consent". Processing ceases absent mandatory legal retention grounds.',
                '11.4. Retention: account profiles until deletion request; order, payment, delivery & refund records for 5 years for accounting/dispute defense; technical security logs up to 12 months, followed by secure deletion or anonymization.',
                '11.5. External payment and messaging providers process data under their own independent agreements and privacy policies.',
            ],
        ],
        [
            'title' => '12. List of Processing Operations',
            'paragraphs' => [
                '12.1. Operations performed include collection, recording, systematization, accumulation, storage, updating, retrieval, use, transfer, anonymization, blocking, deletion, and destruction.',
                '12.2. Processing uses automated systems transmitting data over encrypted telecommunications networks.',
            ],
        ],
        [
            'title' => '13. Cross-Border Data Transfers & Confidentiality',
            'paragraphs' => [
                '13.1. Serving international customers via global payment and cloud infrastructure may involve cross-border transfers strictly necessary to perform the contract and secure the platform.',
                '13.2. The Operator and authorized personnel strictly maintain confidentiality and never disclose data to unauthorized third parties.',
            ],
        ],
        [
            'title' => '14. Final Provisions & Contact Information',
            'paragraphs' => [
                '14.1. Services are intended for users aged 18+ (or legal majority). Minors require legal guardian consent.',
                '14.2. Inquiries and data-subject requests (fulfilled within 10 business days): Email — :email; Telegram — :telegram.',
                '14.3. This Policy remains in effect indefinitely until replaced by a revised version published publicly at :url.',
            ],
        ],
    ],

    'refunds_title' => 'Refund Policy',
    'refunds_intro' => 'This Refund Policy sets out the conditions, timelines, and procedures for refunds on orders placed at :url (:brand). Always verify account region, denomination, and delivery inputs before completing payment.',
    'refunds_sections' => [
        [
            'title' => '1. Eligible Refund Cases',
            'paragraphs' => [
                '1.1. A full (100%) refund is granted in the following cases:',
            ],
            'bullets' => [
                'A paid order is cancelled prior to digital code allocation, delivery, or reveal;',
                'Fulfillment is technically impossible (stock exhausted or supplier API failure) and no alternative delivery is agreed;',
                'A delivered digital code is proven invalid or already redeemed prior to delivery via support review and/or official publisher confirmation.',
            ],
        ],
        [
            'title' => '2. Non-Refundable Cases',
            'paragraphs' => [
                '2.1. Due to the irreversible nature of digital codes (once revealed, a key can be copied or redeemed), valid delivered keys cannot be returned or exchanged after reveal in the Customer Cabinet or via private order link.',
                '2.2. Refunds are not granted for Buyer-side errors, including wrong account region, wrong platform or denomination, mistyped @username/UID/Steam link, or an eSIM-incompatible / carrier-locked smartphone.',
            ],
        ],
        [
            'title' => '3. How to Request a Refund',
            'paragraphs' => [
                '3.1. Submit a request within 72 hours of delivery via your Customer Cabinet, support ticket form at :url, Email (:email), or Telegram (:telegram).',
                '3.2. Include your order number, checkout email, issue description, and (for redemption errors) unedited screenshots showing the error message, account region, and attempt timestamp.',
            ],
        ],
        [
            'title' => '4. Defect Verification Process',
            'paragraphs' => [
                '4.1. Our team logs the claim in CRM and, where applicable, verifies redemption timestamp/status directly with the wholesale supplier or publisher.',
                '4.2. During investigation, the order is held in REFUND_PENDING / MANUAL_REVIEW. Do not publish the disputed code publicly while the claim is open.',
            ],
        ],
        [
            'title' => '5. Review Timeframes & Payout Methods',
            'paragraphs' => [
                '5.1. Initial review completes within 3 business days (or up to 7 business days when awaiting official publisher confirmation).',
                '5.2. Approved refunds are logged in our ledger and settled within 3–10 business days back to the original payment direction (or an agreed FKWallet.io payout). External bank/network fees may apply.',
            ],
        ],
        [
            'title' => '6. Pre-Dispute Resolution & Contacts',
            'paragraphs' => [
                '6.1. Please contact support before opening a payment-system dispute — direct resolution is significantly faster.',
                '6.2. Refund contacts: Email — :email; Telegram — :telegram.',
            ],
        ],
    ],
];
