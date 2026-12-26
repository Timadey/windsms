import Legal from '@/components/site/legal';
import SupportEmail from '@/components/site/support-email';
import { privacy } from '@/routes';
import { Link } from '@inertiajs/react';

const sections = [
    ['Acceptance of terms', (
        <p>
            By registering, accessing, or using windsms, you confirm that you have read, understood, and agreed to these
            Terms and our <Link href={privacy()}>Privacy Policy</Link>. If you do not agree, please discontinue use of
            the Services.
        </p>
    )],
    ['Account registration', (
        <p>
            To access our Services, you must create an account with accurate, complete, and up-to-date information. You
            are responsible for maintaining the confidentiality of your login credentials and for all activities under
            your account.
        </p>
    )],
    ['Permitted use', (
        <ul>
            <li>Use windsms only for lawful business or personal communication.</li>
            <li>Do not send unsolicited, fraudulent, or harmful messages (spam, phishing, or scams).</li>
            <li>Comply with all local telecom and data privacy laws applicable to your location and recipients.</li>
        </ul>
    )],
    ['Prohibited activities', (
        <>
            <p>You agree not to misuse the platform or engage in activities such as:</p>
            <ul>
                <li>Sending deceptive or malicious SMS content</li>
                <li>Violating any applicable anti-spam or telecom regulations</li>
                <li>Reverse-engineering, copying, or reselling our platform without consent</li>
                <li>Attempting unauthorized access to our systems or databases</li>
            </ul>
        </>
    )],
    ['Service availability', (
        <p>
            While we strive for 99% uptime, windsms does not guarantee uninterrupted availability. Temporary downtime may
            occur for maintenance, upgrades, or network issues beyond our control.
        </p>
    )],
    ['Payment and billing', (
        <>
            <p>
                Our services are billed per SMS page from your prepaid Naira wallet. Messages that fail or are reported
                undelivered are refunded to your wallet. Payments made are otherwise non-refundable once campaigns are
                initiated.
            </p>
            <p>
                <strong>Provider fee.</strong> When you top up, a provider fee is added to the amount you choose. It
                covers the cost of processing your payment and is not part of your wallet balance. We show you the fee
                and the total before you pay, and the full amount you chose goes into your wallet.
            </p>
            <p>windsms reserves the right to change pricing or billing models with prior notice to users.</p>
        </>
    )],
    ['Sender ID policy', (
        <p>
            Custom sender IDs must comply with network regulations and cannot impersonate individuals, brands, or
            organizations without authorization. Abuse of sender IDs may result in account suspension.
        </p>
    )],
    ['Intellectual property', (
        <p>
            All content, branding, and software used on windsms remain the property of windsms or its licensors. You are
            granted a limited, non-transferable license to use the Services in accordance with these Terms.
        </p>
    )],
    ['Account suspension or termination', (
        <p>
            We reserve the right to suspend or terminate your account for violations of these Terms, unlawful activity,
            or at our discretion to protect system integrity and other users.
        </p>
    )],
    ['Limitation of liability', (
        <p>
            windsms shall not be liable for indirect, incidental, or consequential damages resulting from service
            interruptions, data loss, or unauthorized access. Your use of the platform is at your own risk.
        </p>
    )],
    ['Indemnification', (
        <p>
            You agree to indemnify and hold windsms harmless from any claims, damages, or expenses arising from your
            misuse of the service, content sent through the platform, or violation of applicable laws.
        </p>
    )],
    ['Modifications to terms', (
        <p>
            windsms may modify these Terms at any time. Updates will be posted on this page with a revised “Last updated”
            date. Continued use after changes indicates your acceptance of the new Terms.
        </p>
    )],
    ['Governing law', (
        <p>
            These Terms are governed by the laws of the Federal Republic of Nigeria. Any disputes shall be resolved
            exclusively in Nigerian courts of competent jurisdiction.
        </p>
    )],
    ['Contact us', (
        <p>
            For questions about these Terms, please contact us at{' '}
            <SupportEmail />.
        </p>
    )],
];

export default function Terms() {
    return (
        <Legal
            title="Terms of Service"
            description="The rules for using windsms, and how payment works."
            updated="26 December 2026"
            intro={
                <>
                    Welcome to <strong>windsms</strong>. These Terms of Service ("Terms") govern your access to and use
                    of our website, SMS platform, APIs, and related services (collectively, the “Services”). By using
                    windsms, you agree to comply with and be bound by these Terms.
                </>
            }
            sections={sections}
        />
    );
}
