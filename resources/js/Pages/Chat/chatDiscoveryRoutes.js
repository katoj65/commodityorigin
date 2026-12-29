export function discoveryActionTargets(listing, offer = null) {
    const targets = {
        view: ['market.show', listing.listing_id],
        sample: listing.can_request_sample ? ['inspection.listing', listing.listing_id] : null,
        buy: listing.can_buy ? ['buy.listing', listing.listing_id] : null,
        interest: offer?.can_express_interest ? ['offers.express-interest', offer.id] : null,
    };

    return Object.fromEntries(Object.entries(targets).filter(([, target]) => target !== null));
}
