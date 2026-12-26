// Mirrors determineNumberOfSms() in app/Contracts/Helpers.php
const GSM =
    /^[@£$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !"#¤%&'()*+,\-./0-9:;<=>?¡A-ZÄÖÑÜ§¿a-zäöñüà^{}\\[~\]|€]*$/;

export const isGsm = (message) => GSM.test(message);

export function countSmsParts(message) {
    const isGsm = GSM.test(message);
    const [single, split] = isGsm ? [160, 153] : [70, 67];
    const length = isGsm
        ? message.length + (message.match(/[\^{}\\[~\]|€]/g) || []).length
        : message.length;

    return length <= single ? 1 : Math.ceil(length / split);
}

export function senderIdsForRoute(senderIds, route) {
    return route === 'corporate'
        ? senderIds.filter((sender) => sender.corporate_approved_at)
        : senderIds;
}
