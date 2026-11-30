/* Queen Dor's Fashion House: sample catalogue shared by all three concepts.
   Names, prices, materials, sizes, symbols and policies are taken from the live
   WooCommerce store (queendorfashionhouse.com, read 30 Nov 2026).
   Products flagged draft:true have copy on the live site that was pasted from
   another product; their descriptions here are draft text for the client to confirm.
   Photos are the store's own, as currently assigned on the live site. */
window.QD_DATA = {
  brand: {
    name: "Queen Dor's Fashion House",
    short: "Queen Dor's",
    line: "Adinkra jewellery, hand-finished in Accra.",
    phone: "+233 54 636 9625",
    email: "info@queendorfashionhouse.com",
    studio: "Haatso, Accra, Ghana",
    instagram: "@queendor_fashionhouse"
  },
  currency: "GHS",
  symbols: {
    "Sankofa": { means: "Go back and fetch it", line: "Carry where you come from into where you're going.", words: "heritage return memory roots family graduation" },
    "Gye Nyame": { means: "Except for God", line: "Wear the reminder that nothing happens outside God's knowledge.", words: "faith god reassurance protection" },
    "Akoma": { means: "The heart", line: "For the days that ask for patience.", words: "love patience heart endurance tolerance" },
    "Duafe": { means: "The wooden comb", line: "A symbol of beauty that is looked after, not just worn.", words: "beauty care femininity" },
    "Dwennimmen": { means: "The ram's horns", line: "Strength that doesn't need to announce itself.", words: "strength humility men unisex" },
    "Adinkrahene": { means: "Chief of all Adinkra symbols", line: "The symbol all other symbols answer to.", words: "leadership greatness standard" },
    "Bese Saka": { means: "The sack of cola nuts", line: "Abundance shared is abundance kept.", words: "abundance togetherness wealth" },
    "Nkyinkyim": { means: "The twisting", line: "For the ones who change shape and keep going.", words: "resilience change journey" },
    "Ese ne Tekrema": { means: "The teeth and the tongue", line: "Two that work together, even when they disagree.", words: "friendship sisters interdependence" , draft: true },
    "Nyame ne Hene": { means: "God is King", line: "A set built around faith.", words: "faith god", draft: true }
  },
  categories: [
    { slug: "necklaces", name: "Necklaces", blurb: "Pendants that carry a symbol. Chains adjust from 16 to 18 inches." },
    { slug: "earrings", name: "Earrings", blurb: "From the Akoma studs to the Nkyinkyim hoops. Light enough for every day." },
    { slug: "bracelets", name: "Bracelets", blurb: "Brass, one size and adjustable." },
    { slug: "rings", name: "Rings", blurb: "Brass Adinkra rings in UK sizes L to V. Other sizes made to order." },
    { slug: "sets", name: "Sets & gifts", blurb: "Pieces boxed together and ready to give." }
  ],
  shipping: [
    { id: "accra", label: "Greater Accra", detail: "Dispatch rider, usually 1–2 working days", cost: 50 },
    { id: "regions", label: "Other regions of Ghana", detail: "Courier, 2–4 working days", cost: 80 },
    { id: "pickup", label: "Pickup in Haatso, Accra", detail: "We message you to arrange a time", cost: 0 }
  ],
  policies: {
    returns: "Exchange or refund within 7 days of delivery, unworn and in original packaging. Earrings can't be returned unless faulty.",
    payment: "Card (Visa, Mastercard) or mobile money (MTN MoMo, Telecel Cash, AirtelTigo) through Paystack. Card details never touch the site.",
    packaging: "Every piece arrives boxed with its symbol and what it means. Sending to someone? We leave the price out.",
    care: "Gold plate: put it on last and take it off first. Brass develops a patina many people prefer."
  },
  products: [
    { id: 1464, slug: "sankofa-pendant-necklace", name: "Sankofa Pendant Necklace", cat: "necklaces", price: 130, material: "Gold-plated", symbols: ["Sankofa"], img: "sankofa-pendant", ratio: 1170/1280, featured: true, tags: ["everyday", "gifting"],
      short: "A pendant for the symbol that means going back for what matters.",
      desc: "The Sankofa bird flies forward with its head turned back. Worn alone or layered, this is the piece people give when they mean something.",
      specs: ["Adjustable chain, 16–18 in", "Also available in a boxed gift set"] },
    { id: 1465, slug: "gye-nyame-pendant-necklace", name: "Gye Nyame Pendant Necklace", cat: "necklaces", price: 130, material: "Gold-plated", symbols: ["Gye Nyame"], img: "gye-nyame-pendant", ratio: 1170/1280, tags: ["everyday"],
      short: "The most widely worn of all Adinkra symbols.",
      desc: "Worn as reassurance as much as declaration: a quiet reminder of what holds everything together.",
      specs: ["Adjustable chain, 16–18 in", "Pairs with the Gye Nyame studs"] },
    { id: 1469, slug: "five-symbols-layered-necklace", name: "Five Symbols Layered Necklace", cat: "necklaces", price: 130, material: "Gold-plated", symbols: ["Adinkrahene", "Bese Saka", "Dwennimmen", "Gye Nyame", "Sankofa"], img: "five-symbols", ratio: 1, featured: true, tags: ["statement", "gifting", "bridal"],
      short: "Five symbols, five meanings, one piece.",
      desc: "Gye Nyame for what holds everything, Sankofa for what you carry, Bese Saka for abundance, Dwennimmen for strength held quietly, and Adinkrahene for the standard.",
      specs: ["Layered chain set", "Each symbol separately finished"] },
    { id: 1466, slug: "akoma-stud-earrings", name: "Akoma Stud Earrings", cat: "earrings", price: 130, material: "Gold-plated", symbols: ["Akoma"], img: "akoma-studs", ratio: 1170/1280, tags: ["everyday", "gifting"],
      short: "Small, everyday, and the easiest first piece to give.",
      desc: "Akoma is the heart: patience, tolerance, endurance. A stud to wear on the days that ask for it.",
      specs: ["Secure post and butterfly", "Light enough for all-day wear"] },
    { id: 1468, slug: "nkyinkyim-hoop-earrings", name: "Nkyinkyim Hoop Earrings", cat: "earrings", price: 130, material: "Gold-plated", symbols: ["Nkyinkyim"], img: "nkyinkyim-hoops", ratio: 1, tags: ["statement"],
      short: "The twisting, for the ones who change shape and keep going.",
      desc: "From the proverb about the twists and turns of life. A larger earring for when the stud is not enough.",
      specs: ["Lightweight despite the size", "Secure clasp"] },
    { id: 1467, slug: "bese-saka-adjustable-bracelet", name: "Bese Saka Adjustable Bracelet", cat: "bracelets", price: 130, material: "Brass", symbols: ["Bese Saka"], img: "bese-saka-bracelet", ratio: 384/461, tags: ["everyday", "gifting"],
      short: "One size, adjustable, and the natural partner to the Sankofa pendant.",
      desc: "A sack of cola nuts stood for affluence and for the people who traded it. Abundance, and the responsibility that comes with it.",
      specs: ["Adjustable closure, one size fits most", "Stacks with the Adinkrahene set"] },
    { id: 1463, slug: "adinkrahene-stacking-ring-set", name: "Adinkrahene Stacking Ring Set", cat: "rings", price: 650, material: "Brass", symbols: ["Adinkrahene"], img: "adinkrahene-rings", ratio: 1170/1280, featured: true, sizes: ["L", "N", "P", "R", "T", "V"], tags: ["statement", "gifting"],
      short: "Three bands, the chief of all Adinkra symbols.",
      desc: "Wear all three, or one at a time. Concentric circles: leadership, greatness, the standard the other symbols are measured against.",
      specs: ["Set of three rings", "UK sizes L–V"] },
    { id: 1462, slug: "dwennimmen-signet-ring", name: "Dwennimmen Signet Ring", cat: "rings", price: 480, material: "Brass", symbols: ["Dwennimmen"], img: "dwennimmen-signet", ratio: 1170/1280, sizes: ["L", "N", "P", "R", "T", "V"], tags: ["statement"],
      short: "Strength and humility held at once: the ram's horns.",
      desc: "A signet shape with the Dwennimmen motif. Unisex, and the piece that tends to be bought for someone else.",
      specs: ["UK sizes L–V", "Made to order in other sizes"] },
    { id: 1461, slug: "duafe-statement-ring", name: "Duafe Statement Ring", cat: "rings", price: 420, material: "Brass", symbols: ["Duafe"], img: "duafe-ring", ratio: 1170/1280, sizes: ["L", "N", "P", "R", "T", "V"], tags: ["statement"],
      short: "The comb that stands for beauty looked after, not just worn.",
      desc: "A wide statement band with the Duafe motif. Best worn alone, on the index or middle finger, where the carving reads.",
      specs: ["UK sizes L–V", "Made to order in other sizes"] },
    { id: 1470, slug: "sankofa-necklace-akoma-earring-gift-set", name: "Sankofa Necklace & Akoma Earring Gift Set", cat: "sets", price: 130, material: "Gold-plated", symbols: ["Sankofa", "Akoma"], img: "gift-set-sankofa-akoma", ratio: 1170/1280, tags: ["gifting", "bridal"],
      short: "The pendant and the studs, boxed together.",
      desc: "Sankofa for where you come from, Akoma for the patience it takes. A set made for giving: birthdays, graduations, and the ones who have been there.",
      specs: ["Boxed and ready to give", "Saves against buying the pieces separately"] },
    { id: 9570, slug: "sankofa-earrings-and-necklace-set", name: "Sankofa Earrings & Necklace Set", cat: "sets", price: 220, material: "Gold-plated", symbols: ["Sankofa"], img: "sankofa-set", ratio: 640/1080, isNew: true, draft: true, tags: ["gifting"],
      short: "The Sankofa pendant with matching earrings.",
      desc: "Matching Sankofa earrings and necklace, boxed together. Draft copy: the live listing currently carries the Bese Saka bracelet's description.",
      specs: ["Boxed set", "Material to be confirmed by the studio"] },
    { id: 9572, slug: "gye-nyame-earrings-and-necklace-set", name: "Gye Nyame Earrings & Necklace Set", cat: "sets", price: 220, material: "Gold-plated", symbols: ["Gye Nyame"], img: "gye-nyame-set", ratio: 1, isNew: true, draft: true, tags: ["gifting"],
      short: "Gye Nyame pendant and studs in one box.",
      desc: "The Gye Nyame pendant with matching earrings. Draft copy: the live listing currently carries the Bese Saka bracelet's description.",
      specs: ["Boxed set", "Material to be confirmed by the studio"] },
    { id: 9575, slug: "nyame-ne-hene-set", name: "Nyame ne Hene Earrings, Necklace & Bracelet Set", cat: "sets", price: 320, material: "Gold-plated", symbols: ["Nyame ne Hene"], img: "nyame-ne-hene-set", ratio: 840/1198, isNew: true, draft: true, tags: ["gifting", "statement"],
      short: "Three matching pieces: earrings, necklace and bracelet.",
      desc: "A full matching set. Draft copy: the live listing currently carries the Bese Saka bracelet's description.",
      specs: ["Three-piece boxed set", "Material to be confirmed by the studio"] },
    { id: 9559, slug: "ese-ne-tekrema-set", name: "Ese ne Tekrema Earrings & Necklace", cat: "sets", price: 180, material: "Gold-plated", symbols: ["Ese ne Tekrema"], img: "ese-ne-tekrema", ratio: 960/1280, isNew: true, draft: true, tags: ["gifting", "everyday"],
      short: "Matching earrings and pendant: the teeth and the tongue.",
      desc: "A matching pair for friendship and the people you work things out with. Draft copy: the live listing currently carries the Bese Saka bracelet's description.",
      specs: ["Matching earrings and pendant", "Material to be confirmed by the studio"] }
  ]
};
