import Legal from '@/components/site/legal';
import SupportEmail from '@/components/site/support-email';

const sections = [
    ['Information we collect', (
        <>
            <p>We collect information to provide and improve our services:</p>
            <ul>
                <li><strong>Personal information:</strong> name, email, phone, business name, and payment details.</li>
                <li><strong>Usage information:</strong> IP address, device type, activity logs, and access times.</li>
                <li>
                    <strong>Message and contact data:</strong> temporary storage of campaign contacts and message content
                    for delivery and compliance.
                </li>
            </ul>
        </>
    )],
    ['How we use your information', (
        <ul>
            <li>Provide, operate, and maintain our services</li>
            <li>Process payments and manage subscriptions</li>
            <li>Send notifications and system updates</li>
            <li>Prevent spam, fraud, and unauthorized access</li>
            <li>Comply with telecom and data protection laws</li>
        </ul>
    )],
    ['Data retention', (
        <p>
            We retain your information only as long as necessary to fulfill service purposes, comply with the law, and
            resolve disputes. Once no longer needed, your data is securely deleted or anonymized.
        </p>
    )],
    ['Cookies and tracking', (
        <p>
            windsms uses cookies to keep you signed in, remember your preferences, and analyze usage. You may disable
            cookies in your browser settings, though some features may not function properly.
        </p>
    )],
    ['Data security', (
        <p>
            We employ strong security measures including SSL encryption, secure payment gateways, and access control
            systems. However, no online platform is 100% secure. Protect your credentials and account access.
        </p>
    )],
    ['Sharing and disclosure', (
        <p>
            We share limited data with trusted third parties like telecom partners, payment processors, and analytics
            tools, strictly for operational purposes. We may also disclose data if required by law or regulatory
            authorities.
        </p>
    )],
    ['Your rights', (
        <p>
            You can access, correct, or delete your personal data at any time. You may also withdraw consent for
            marketing messages. Contact us at <SupportEmail /> for any requests.
        </p>
    )],
    ['Third-party links', (
        <p>
            Our platform may link to third-party websites or tools. We are not responsible for their content or privacy
            practices. Review their policies before using their services.
        </p>
    )],
    ["Children's privacy", (
        <p>windsms is not intended for children under 16. We do not knowingly collect personal data from minors.</p>
    )],
    ['Updates to this policy', (
        <p>
            We may update this Privacy Policy from time to time. Changes will be posted here with a revised “Last
            updated” date. Continued use of windsms after updates means you accept the revised policy.
        </p>
    )],
    ['Contact us', <p key="contact">Write to us at <SupportEmail />.</p>],
];

export default function Privacy() {
    return (
        <Legal
            title="Privacy Policy"
            description="What windsms collects, why, and how to ask about it."
            updated="5 November 2025"
            intro={
                <>
                    Welcome to <strong>windsms</strong> (“we,” “our,” or “us”). Your privacy is important to us. This
                    Privacy Policy explains how we collect, use, and protect your information when you use our platform
                    and related services. By using windsms, you agree to the terms of this policy.
                </>
            }
            sections={sections}
        />
    );
}
