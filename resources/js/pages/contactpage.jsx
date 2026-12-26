import SiteLayout from '@/layouts/site-layout';
import { usePage } from '@inertiajs/react';
import { ChevronRight, Mail, MapPin, MessageCircle, Phone } from 'lucide-react';

const waysTo = (email) => [
    { icon: MessageCircle, title: 'Chat on WhatsApp', hint: 'Opens a chat with us', href: 'https://wa.me/2349079772482', away: true },
    { icon: Mail, title: 'Send an email', hint: email, href: `mailto:${email}` },
    { icon: Phone, title: 'Call us', hint: '+234 90 CALL WIND', href: 'tel:+2349022559463' },
];

export default function Contact() {
    const { supportEmail } = usePage().props;

    return (
        <SiteLayout
            title="Contact"
            description="Reach the windsms team on WhatsApp, by email or by phone."
            heading="Talk to us"
            lead="A question, a partnership idea, or help with your account. We’re here."
            pose="hello"
        >
            <div className="flex w-full max-w-xl flex-col">
                {waysTo(supportEmail).map(({ icon: Icon, title, hint, href, away }) => (
                    <a
                        key={title}
                        href={href}
                        {...(away && { target: '_blank', rel: 'noopener noreferrer' })}
                        className="flex min-h-[72px] items-center gap-3.5 border-b py-2.5"
                    >
                        <span className="flex size-11 shrink-0 items-center justify-center rounded-xl bg-muted text-primary">
                            <Icon className="size-[22px]" />
                        </span>
                        <span className="min-w-0 flex-1">
                            <span className="block text-base font-bold">{title}</span>
                            <span className="block text-sm text-muted-foreground">{hint}</span>
                        </span>
                        <ChevronRight className="size-[18px] shrink-0 text-muted-foreground" />
                    </a>
                ))}
                <p className="flex min-h-[72px] items-center gap-3.5 py-2.5 text-sm text-muted-foreground">
                    <span className="flex size-11 shrink-0 items-center justify-center rounded-xl bg-muted text-primary">
                        <MapPin className="size-[22px]" />
                    </span>
                    Ikeja, Lagos, Nigeria
                </p>
            </div>
        </SiteLayout>
    );
}
