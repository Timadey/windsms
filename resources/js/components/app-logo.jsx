export default function AppLogo({ className = 'h-7' }) {
    return (
        <>
            <img
                src="/brand/logo/windsms-wordmark.svg"
                alt="windsms"
                className={`${className} w-auto group-data-[collapsible=icon]:hidden dark:hidden`}
            />
            <img
                src="/brand/logo/windsms-wordmark-white.svg"
                alt="windsms"
                className={`${className} hidden w-auto dark:block dark:group-data-[collapsible=icon]:hidden`}
            />
            {/* Only the mark fits in the collapsed sidebar. */}
            <img
                src="/brand/logo/windsms-mark.svg"
                alt="windsms"
                className="hidden w-7 group-data-[collapsible=icon]:block dark:group-data-[collapsible=icon]:hidden"
            />
            <img
                src="/brand/logo/windsms-mark-white.svg"
                alt="windsms"
                className="hidden w-7 dark:group-data-[collapsible=icon]:block"
            />
        </>
    );
}
