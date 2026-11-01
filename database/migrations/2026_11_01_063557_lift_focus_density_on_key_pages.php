<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Client asked for higher focus-keyword density on the main
     * marketing pages (home, about, manufacturing, products, global
     * presence, Ahmedabad). Focus phrases now appear 6-8 times per
     * page (roughly 0.65-0.9% density, still well under the 2.5%
     * stuffing cap) instead of 3-4. Each addition is a full sentence
     * appended to an existing paragraph so the copy stays natural.
     * Swaps match the seeded default exactly, so admin edits stay
     * untouched.
     */
    public function up(): void
    {
        $swaps = [
            'home' => [
                'about_p2' => [
                    'What sets us apart among pharma companies in India is how much sits under one roof: a WHO-GMP facility in Mundra, Gujarat with in-house regulatory, QC laboratory, QA and design teams producing compliant, market-ready packaging.',
                    'What sets us apart among pharma companies in India is how much sits under one roof: a WHO-GMP facility in Mundra, Gujarat with in-house regulatory, QC laboratory, QA and design teams producing compliant, market-ready packaging. It is the operating scale pharma manufacturers in India spend decades building toward.',
                ],
                'global_body' => [
                    'A pharmaceutical exporter India dispatches from to 24+ countries across Africa, the Middle East, Asia and the Pacific, with offices in the UK, Sierra Leone and Liberia.',
                    'A pharmaceutical exporter India dispatches from to 24+ countries across Africa, the Middle East, Asia and the Pacific, with offices in the UK, Sierra Leone and Liberia. Few pharma manufacturers in India run that reach from a single audited works.',
                ],
                'brands_lead' => [
                    'Registered Nymak brands supplied across West Africa under WHO-GMP conditions: Alumak, Cefmak, Cipromak, Zincomak and more.',
                    'Registered Nymak brands supplied across West Africa under WHO-GMP conditions: Alumak, Cefmak, Cipromak, Zincomak and more, the kind of brand equity pharma manufacturers in India spend decades earning.',
                ],
                'faq_lead' => [
                    'Straight answers about who we are, what we make and how we export.',
                    'Straight answers from pharma manufacturers in India about who we are, what we make and how we export.',
                ],
            ],
            'about' => [
                'hero_lead' => [
                    'From a single injectable for the South Pacific to a Star Export House supplying 24+ countries. The story of Nymak Pharma is a story of quality compounding.',
                    'From a single injectable for the South Pacific to a Star Export House supplying 24+ countries. The story of Nymak Pharma is a story of quality compounding. Few pharmaceutical companies in India trace that whole arc under one roof.',
                ],
                'story_p2' => [
                    'The first product was Sterilized Water for Injections BP in 5 ml and 10 ml plastic ampoules. The first clients were in the South Pacific: hospitals and medical stores thousands of kilometres from dependable supply. Every consignment carried the same principle: behind every product is a person in need.',
                    'The first product was Sterilized Water for Injections BP in 5 ml and 10 ml plastic ampoules. The first clients were in the South Pacific: hospitals and medical stores thousands of kilometres from dependable supply. Every consignment carried the same principle: behind every product is a person in need. Reliability at that distance is what separates pharmaceutical companies in India that export from those that merely ship.',
                ],
                'story_p3' => [
                    'The early photographs tell it best: the first office, the first labelled cartons bound for Lae, the first containers rolling to port. Twenty-five years on, the desk has become a WHO-GMP facility serving 24+ countries. The conviction has not changed.',
                    'The early photographs tell it best: the first office, the first labelled cartons bound for Lae, the first containers rolling to port. Twenty-five years on, the desk has become a WHO-GMP facility serving 24+ countries. The conviction has not changed. Among pharmaceutical companies in India, that arc from a single desk to a certified exporter is the story buyers return to.',
                ],
            ],
            'manufacturing' => [
                'hero_lead' => [
                    'Nymak Pharma consolidates its operations at Plot No. 22, Phase 3, Port Biz Industrial Park, Kandla-Mundra Highway, Mundra (Kutch), Gujarat, minutes from two of India\'s busiest export ports. Production, quality control, regulatory affairs, design and warehousing all run from this single WHO-GMP certified site.',
                    'Nymak Pharma consolidates its operations at Plot No. 22, Phase 3, Port Biz Industrial Park, Kandla-Mundra Highway, Mundra (Kutch), Gujarat, minutes from two of India\'s busiest export ports. Production, quality control, regulatory affairs, design and warehousing all run from this single WHO-GMP certified site. It is the footprint drug manufacturing companies in India need to serve regulated markets credibly.',
                ],
                'overview_p2' => [
                    'The facility operates under WHO-GMP certification with ISO 13485:2016 quality management systems, the standard partners expect of a pharmaceutical manufacturing company in India supplying regulated markets. Production is supported by a structure that keeps the critical functions in-house: a quality control laboratory analysing every batch lot, a quality assurance team approving each release, a regulatory affairs team handling dossiers and registrations, a design team producing market-compliant packaging, and a logistics function managing warehousing and dispatch. Documented processes cover the full production cycle, from raw-material control and compounding through filling, labelling and final inspection, with batch records tracing every consignment back to its source.',
                    'The facility operates under WHO-GMP certification with ISO 13485:2016 quality management systems, the standard partners expect of a pharmaceutical manufacturing company in India supplying regulated markets. Production is supported by a structure that keeps the critical functions in-house: a quality control laboratory analysing every batch lot, a quality assurance team approving each release, a regulatory affairs team handling dossiers and registrations, a design team producing market-compliant packaging, and a logistics function managing warehousing and dispatch. Documented processes cover the full production cycle, from raw-material control and compounding through filling, labelling and final inspection, with batch records tracing every consignment back to its source. That depth is the evidence drug manufacturing companies in India are asked for before a first purchase order.',
                ],
                'capabilities_lead' => [
                    'Quality, regulatory, design and logistics under one roof, so partners deal with one accountable team from batch to bill of lading. Each function below exists because a medicine manufacturing company in India exporting to 24+ markets cannot afford to subcontract the things buyers audit.',
                    'Quality, regulatory, design and logistics under one roof, so partners deal with one accountable team from batch to bill of lading. Each function below exists because a medicine manufacturing company in India exporting to 24+ markets cannot afford to subcontract the things buyers audit. That boundary is what serious drug manufacturing companies in India are really selling.',
                ],
            ],
            'products.index' => [
                'hero_lead' => [
                    'Four segments, 300+ line items, one quality standard. Every product ships under WHO-GMP conditions with registration support for your market.',
                    'Four segments, 300+ line items, one quality standard. Every product ships under WHO-GMP conditions with registration support for your market. It is the consistency pharmaceutical suppliers in India are audited on first.',
                ],
                'body_p5' => [
                    'Documentation is part of the product. Our in-house regulatory affairs team prepares and maintains product dossiers for destination-market registration, our design team produces compliant labelling and artwork in the languages your market requires, and our quality team supplies batch certificates of analysis with every consignment. For many pharmaceutical products buyers, that paperwork is what turns a quotation into an approved supplier listing, and it is handled by the same company that fills the containers.',
                    'Documentation is part of the product. Our in-house regulatory affairs team prepares and maintains product dossiers for destination-market registration, our design team produces compliant labelling and artwork in the languages your market requires, and our quality team supplies batch certificates of analysis with every consignment. For many pharmaceutical products buyers, that paperwork is what turns a quotation into an approved supplier listing, and it is handled by the same company that fills the containers. Few pharmaceutical suppliers in India control that file end to end; we do.',
                ],
                'body_p7' => [
                    'The brands programme deserves a note of its own. In West African markets our registered Nymak names, including Alumak, Cefmak, Cipromak, Amoximak, Clavmak and Zincomak, give distributors a marketed identity from day one: registered trademarks, established packaging, and product literature the local teams already know. For a medicines supplier entering a new territory, that brand equity shortens the distance between registration and first sales.',
                    'The brands programme deserves a note of its own. In West African markets our registered Nymak names, including Alumak, Cefmak, Cipromak, Amoximak, Clavmak and Zincomak, give distributors a marketed identity from day one: registered trademarks, established packaging, and product literature the local teams already know. For a medicines supplier entering a new territory, that brand equity shortens the distance between registration and first sales. It is an advantage pharmaceutical suppliers in India can offer that traders cannot.',
                ],
                'cta_card_body' => [
                    'Our regulatory team supports custom presentations, pack sizes and market-specific registrations. Tell us what your market needs.',
                    'Our regulatory team supports custom presentations, pack sizes and market-specific registrations. Tell us what your market needs. It is how pharmaceutical suppliers in India turn a catalogue into a standing supply agreement.',
                ],
            ],
            'markets.index' => [
                'hero_lead' => [
                    'Operating in over 24 countries like Somalia, Kenya, D R Congo, Nigeria and Sierra Leone, we bring more than healthcare products. We bring dedication. As a pharmaceutical export company in India working across West, Central, East and Southern Africa, the Middle East, Asia and the South Pacific, our commitment is clear at every step: to improve lives by delivering quality and efficacious products and leaving a positive footprint wherever we go.',
                    'Operating in over 24 countries like Somalia, Kenya, D R Congo, Nigeria and Sierra Leone, we bring more than healthcare products. We bring dedication. As a pharmaceutical export company in India working across West, Central, East and Southern Africa, the Middle East, Asia and the South Pacific, our commitment is clear at every step: to improve lives by delivering quality and efficacious products and leaving a positive footprint wherever we go. A pharmaceutical exporter India regulators can audit, importers can visit and partners can build a territory on.',
                ],
                'presence_p2' => [
                    'Blue pins are ethical markets: Cameroon, Tchad and Burkina Faso, where prescription-led promotion and registered products serve doctors, pharmacies and hospitals directly. Green pins are partner markets: Nigeria, Senegal, Mauritania, Angola, DR Congo, Kenya, Somalia, Burundi, Malawi, South Africa, Iraq, Azerbaijan, the Philippines, and our founding region across the South Pacific: Papua New Guinea, Solomon Islands, Vanuatu, Tonga, Fiji and Western Samoa, where appointed distributors carry our registered ranges under local partnerships. In partner markets our role runs deeper than dispatching cartons: we prepare the registration dossiers, produce the market-compliant artwork, and stand behind every batch with the certificates authorities ask for, while our partners run the commercial territory they know best.',
                    'Blue pins are ethical markets: Cameroon, Tchad and Burkina Faso, where prescription-led promotion and registered products serve doctors, pharmacies and hospitals directly. Green pins are partner markets: Nigeria, Senegal, Mauritania, Angola, DR Congo, Kenya, Somalia, Burundi, Malawi, South Africa, Iraq, Azerbaijan, the Philippines, and our founding region across the South Pacific: Papua New Guinea, Solomon Islands, Vanuatu, Tonga, Fiji and Western Samoa, where appointed distributors carry our registered ranges under local partnerships. In partner markets our role runs deeper than dispatching cartons: we prepare the registration dossiers, produce the market-compliant artwork, and stand behind every batch with the certificates authorities ask for, while our partners run the commercial territory they know best. That division of labour is where a pharmaceutical exporter India-side proves the difference between a partner network and a postal address.',
                ],
                'presence_p4' => [
                    'For buyers weighing an Indian pharmaceutical exporter against regional alternatives, this is the practical difference: presence markets get an accountable local office, ethical markets get a promotion-compliant field presence, and partner markets get a supplier whose regulatory file arrives complete. If your country is not yet on the board, the conversation starts the same way: tell us your product list and your market, and our exports team will map the route. Because dossier work sits in-house, new-market scoping is part of the normal enquiry: we tell you what registration your authority expects before we quote, not after the first order stalls.',
                    'For buyers weighing an Indian pharmaceutical exporter against regional alternatives, this is the practical difference: presence markets get an accountable local office, ethical markets get a promotion-compliant field presence, and partner markets get a supplier whose regulatory file arrives complete. If your country is not yet on the board, the conversation starts the same way: tell us your product list and your market, and our exports team will map the route. Because dossier work sits in-house, new-market scoping is part of the normal enquiry: we tell you what registration your authority expects before we quote, not after the first order stalls. For partners weighing a pharmaceutical exporter India can document against one that merely promises, the file is the answer.',
                ],
                'presence_p5' => [
                    'The map keeps growing. New registrations are in progress across additional African and Asian markets, and partners evaluating pharmaceutical suppliers India offers for long-term programmes are welcome to ask about upcoming territory plans. Wherever a pin lands next, it joins a network that has been compounding since a single consignment left for the South Pacific in 1998. Each year the board gains pins; the standard behind them does not move.',
                    'The map keeps growing. New registrations are in progress across additional African and Asian markets, and partners evaluating pharmaceutical suppliers India offers for long-term programmes are welcome to ask about upcoming territory plans. Wherever a pin lands next, it joins a network that has been compounding since a single consignment left for the South Pacific in 1998. Each year the board gains pins; the standard behind them does not move. Partners weighing a pharmaceutical exporter India that documents against one that discounts tend to start the conversation here.',
                ],
                'cta_body' => [
                    'We open new markets with the right partners. If you distribute pharmaceuticals or manage public health procurement, let\'s discuss your territory.',
                    'We open new markets with the right partners. If you distribute pharmaceuticals or manage public health procurement and need a pharmaceutical exporter India-side with presence on the ground, let\'s discuss your territory.',
                ],
            ],
            'ahmedabad' => [
                'why_p2' => [
                    'For partners comparing pharma companies Ahmedabad hosts, the practical result is response time: a regulatory question, a dossier request or a packaging revision reaches the people who own it in hours, not through a chain of intermediaries. Decisions happen where management sits, and management sits here. For a pharma company Ahmedabad buyers shortlist, that proximity shows up in the details: faster dossier turnaround, same-day answers on stock, and packaging revisions that close in days rather than weeks.',
                    'For partners comparing pharma companies Ahmedabad hosts, the practical result is response time: a regulatory question, a dossier request or a packaging revision reaches the people who own it in hours, not through a chain of intermediaries. Decisions happen where management sits, and management sits here. For a pharma company Ahmedabad buyers shortlist, that proximity shows up in the details: faster dossier turnaround, same-day answers on stock, and packaging revisions that close in days rather than weeks. For a pharma manufacturing company in Ahmedabad, that proximity is the product.',
                ],
                'works_p1' => [
                    'Head Office & Works sits at Plot No. 22, Phase 3, Port Biz Industrial Park, Kandla-Mundra Highway, Bhadreshwar, Mundra (Kutch), Gujarat, housing production, the QC laboratory, QA release and warehousing. The Ahmedabad corporate office runs the commercial functions around it. Together they make Nymak a pharmaceutical company Gujarat can offer the world: audited works at the port, accountable management in the city. Visiting partners typically see both: the manufacturing floor in the morning, the regulatory and design teams in the afternoon. The two addresses share one reporting line, so what a partner is promised in the Ahmedabad boardroom is what the Mundra works dispatches.',
                    'Head Office & Works sits at Plot No. 22, Phase 3, Port Biz Industrial Park, Kandla-Mundra Highway, Bhadreshwar, Mundra (Kutch), Gujarat, housing production, the QC laboratory, QA release and warehousing. The Ahmedabad corporate office runs the commercial functions around it. Together they make Nymak a pharmaceutical company Gujarat can offer the world: audited works at the port, accountable management in the city. Visiting partners typically see both: the manufacturing floor in the morning, the regulatory and design teams in the afternoon. The two addresses share one reporting line, so what a partner is promised in the Ahmedabad boardroom is what the Mundra works dispatches. A pharma manufacturing company in Ahmedabad is only as credible as the site behind it, and this one opens its doors to client audits.',
                ],
                'cta_body' => [
                    'Tell us your product list and destination market. The Ahmedabad team responds with availability, registration status and lead times. Whether you are evaluating pharmaceutical manufacturers Gujarat offers for a national tender or a private-label programme, the enquiry lands on the desk that can answer it.',
                    'Tell us your product list and destination market. The Ahmedabad team responds with availability, registration status and lead times. Whether you are evaluating pharmaceutical manufacturers Gujarat offers for a national tender or a private-label programme, the enquiry lands on the desk that can answer it. That is the difference a pharma manufacturing company in Ahmedabad with its own works makes.',
                ],
            ],
        ];

        foreach ($swaps as $page => $keys) {
            foreach ($keys as $key => [$old, $new]) {
                DB::table('page_contents')
                    ->where('page', $page)->where('key', $key)->where('value', $old)
                    ->update(['value' => $new]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
