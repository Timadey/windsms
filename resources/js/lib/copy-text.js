/** Copy to the clipboard, also where browsers only allow the old way (plain http). */
export async function copyText(text) {
    try {
        await navigator.clipboard.writeText(text);
        return true;
    } catch {
        const area = document.createElement('textarea');
        area.value = text;
        area.setAttribute('readonly', '');
        area.style.position = 'fixed';
        area.style.opacity = '0';
        // Inside an open dialog, focus may not leave it.
        (document.querySelector('[role="dialog"]') ?? document.body).appendChild(area);
        area.select();
        const copied = document.execCommand('copy');
        area.remove();
        return copied;
    }
}
