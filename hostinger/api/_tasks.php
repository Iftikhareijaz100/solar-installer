<?php
// What each free tool asks the AI to do. The visitor picks a task by name and never writes the instructions.
if (!function_exists('sr_config')) { http_response_code(404); exit; }

function sr_tasks(): array {
    return [
        'labels' => ['images' => 4, 'needs_image' => true, 'tokens' => 900, 'prompt' =>
            'The photos are rating labels of solar equipment. Each is introduced as panel, inverter or battery. Read them. Return '
            . '{"panel":{"model":string,"watt":number,"voc":number,"vmp":number,"isc":number,"imp":number,"coeff":number,"maxsys":number},'
            . '"inverter":{"model":string,"maxdc":number,"mpptmin":number,"mpptmax":number,"maxisc":number,"maximp":number,"maxpv":number,"battmin":number,"battmax":number,"maxcharge":number},'
            . '"battery":{"model":string,"volt":number,"ah":number,"maxcharge":number,"chargev":number,"chem":"lithium"|"lead-acid"}}. '
            . 'Numbers have no units; give watts in W, not kW. coeff is the Voc temperature coefficient in percent per degree C, only if printed. '
            . 'maxisc and maximp are per MPPT input. Omit a whole object when there is no photo of that item.'],
        'bill' => ['images' => 2, 'needs_image' => true, 'tokens' => 2200, 'prompt' =>
            'The photo is a Pakistani electricity bill. Return {"disco":string,"name":string,"reference":string,"address":string,"tariff":string,'
            . '"phase":"single"|"three","load_kw":number,"month":string,"due":"YYYY-MM-DD","previous":number,"present":number,"multiplier":number,'
            . '"units":number,"import_units":number,"export_units":number,"export_rate":number,"amount":number,"arrears":number,'
            . '"charges":[{"label":string,"amount":number}],"summary":[string]}. summary is at most 7 short sentences that explain this bill to the customer in plain words.'],
        'quote' => ['images' => 0, 'needs_image' => false, 'tokens' => 1400, 'prompt' =>
            'Turn the solar installer\'s note (English, Urdu or Roman Urdu) into quotation lines. Return {"customer":string,"city":string,"kw":number,'
            . '"items":[{"name":string,"qty":number,"unit":string,"price":number}],"notes":string}. price is the price of one unit in rupees and must come '
            . 'from the note or from the installer\'s rate list. Otherwise it is null. Never estimate a price. Item names are in English.'],
        'serials' => ['images' => 6, 'needs_image' => true, 'tokens' => 1000, 'prompt' =>
            'The photos show labels of installed solar equipment. Return {"items":[{"type":"Panel"|"Inverter"|"Battery"|"Other","brand":string,"model":string,"serial":string}]}. '
            . 'Copy each serial number exactly as printed. If several serial numbers are visible, return one item for each.'],
        'fault' => ['images' => 2, 'needs_image' => false, 'tokens' => 2000, 'prompt' =>
            'Explain a solar inverter or battery error from a screen photo and/or the description. Return {"brand":string,"code":string,"meaning":string,'
            . '"causes":[string],"checks":[string],"danger":boolean,"confidence":"high"|"low"}. checks are only things an owner can safely do: read the screen, '
            . 'note the time, look for tripped breakers without opening any cover, restart by the manual\'s procedure. Never say to open equipment, touch wiring or DC connectors, '
            . 'or bypass a protection. Set danger true for smoke, burning smell, heat, swelling, sparks, arc fault or insulation fault. '
            . 'If you are not sure what this code means on this brand, set confidence "low" and say so in meaning.'],
        'rates' => ['images' => 3, 'needs_image' => true, 'tokens' => 3500, 'prompt' =>
            'The photos are a solar supplier\'s price list. Return {"date":string,"items":[{"category":"Panel"|"Inverter"|"Battery"|"Structure"|"Cable"|"Other",'
            . '"brand":string,"model":string,"watt":number,"price":number,"per_watt":number}]}. price is the price of one item in rupees. per_watt is rupees per watt '
            . 'only when the list prints a per watt rate; then leave price null. At most 60 rows.'],
    ];
}
