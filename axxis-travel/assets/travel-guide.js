// Both local search and the optional language model feed the same catalogue lookup.
const numberWords = { one: 1, two: 2, three: 3, four: 4, five: 5, six: 6, seven: 7, ten: 10, fourteen: 14 };
const topics = [
    ['hello', /^(?:hi|hello|hey|salaam|salam|assalamu alaikum|assalam o alaikum|السلام علیکم|السلام عليكم|مرحبا)[.!؟ ]*$/],
    ['help', /medical advice|urgent help|special assistance|complex request|legal advice|guarantee|disability|wheelchair|medical condition/],
    ['refunds', /cancel|refund/],
    ['contact', /whatsapp|contact|human|speak to|phone|email|agent|rabta|رابطہ|تواصل/],
    ['about', /registered|registration|companies house|about axxis/],
    ['booking', /book(ing)?\b|quote|quotation|deposit|reserve|payment/],
    ['inclusions', /includ|inclusion|cover(ed|s)?\b|shamil|meals|food|transport|transfers/],
    ['dates', /which day|what day|\bdates?\b|availability|kab |when |today|tomorrow|next week|monday|tuesday|wednesday|thursday|friday|saturday|sunday/],
    ['airports', /which airports|what airports|departure airports|where .*fly from/],
    ['visa', /visa|passport|documents/],
    ['packages', /umrah|offers?|packages?|deals?|budget|cheap|cost|price|kitn|sast|ramadan|family|couple|holiday|pilgrim/],
    ['hotels', /hotel|room|accommodation/],
    ['tours', /tour|turkey|türkiye|malaysia|azerbaijan|thailand|cappadocia/],
    ['flights', /flight|airline|baggage/],
];

export function privateQuestion(value) {
    return /@|https?:|www\.|\bsk-or-|\b(?:passport|card)\s*(?:no\.?|number|#)?\s*[:=]?\s*[a-z]{0,3}\d{5,}|(?:\p{Nd}[ ()+.-]*){9,}/iu.test(value);
}

const weekdays = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];
export function interpret(question, guide) {
    const text = question.toLowerCase()
        .replace(/[۰-۹٠-٩]/g, char => String(char.charCodeAt(0) & 15))
        .replace(/لندن/g, ' london ').replace(/مانچسٹر|مانشستر/g, ' manchester ')
        .replace(/برمنگھم|برمنغهام/g, ' birmingham ').replace(/ایڈنبرا|إدنبرة/g, ' edinburgh ')
        .replace(/جمعہ|جمعے|الجمعة|\bjumma(?:h)?\b/g, ' friday ').replace(/ہفتہ|السبت/g, ' saturday ')
        .replace(/اتوار|الأحد/g, ' sunday ').replace(/پیر|الاثنين/g, ' monday ').replace(/منگل|الثلاثاء/g, ' tuesday ')
        .replace(/بدھ|الأربعاء/g, ' wednesday ').replace(/جمعرات|الخميس/g, ' thursday ')
        .replace(/آج|اليوم|\baaj\b/g, ' today ').replace(/غدا|کل|\bkal\b/g, ' tomorrow ')
        .replace(/راتیں|راتوں|رات|ليال[يٍ]?|ليلة|دن/g, ' nights ').replace(/ستارے|ستارہ|اسٹار|نجوم/g, ' stars ')
        .replace(/عمرہ|عمرة|پیکیج|باقات/g, ' umrah ').replace(/ویزا|تأشيرة/g, ' visa ')
        .replace(/تاریخ|موعد|تاريخ|کب/g, ' date ').replace(/ہوٹل|فندق/g, ' hotel ')
        .replace(/شامل|تشمل/g, ' included ').replace(/\s+/g, ' ').replace(/(\d),(?=\d{3})/g, '$1')
        .replace(/\b(one|two|three|four|five|six|seven|ten|fourteen)\b/g, word => numberWords[word]);
    const fields = {};
    const named = guide.offers.find(item => item.title && text.includes(item.title.toLowerCase()));
    if (named) fields.packageId = named.id;
    for (const [name, choices] of [['airport', guide.airports], ['stopover', guide.stopovers]]) {
        const found = [...choices].sort((a, b) => b.length - a.length).find(place => text.includes(place.toLowerCase()));
        if (found) fields[name] = found;
    }
    if (/\bheathrow\b/.test(text)) fields.airport = 'London Heathrow';
    if (/\bgatwick\b/.test(text)) fields.airport = 'London Gatwick';
    const weekday = weekdays.find(name => text.includes(name));
    if (weekday) fields.weekday = weekday;
    const relative = text.match(/\b(today|tomorrow|next week)\b/);
    if (relative) fields.relative = relative[0];
    const date = text.match(/\b(20\d\d)-(\d\d)-(\d\d)\b/);
    if (date) {
        fields.year = Number(date[1]);
        fields.month = Number(date[2]);
        fields.day = Number(date[3]);
    } else {
        const month = guide.months.findIndex(name =>
            new RegExp('\\b(?:' + name + '|' + name.slice(0, 3) + ')\\b', 'i').test(text.replace(/\bmay i\b/, '')));
        if (month >= 0) {
            fields.month = month + 1;
            const prefix = guide.months[month].slice(0, 3).toLowerCase();
            const day = text.match(new RegExp('(?:\\b(\\d{1,2})(?:st|nd|rd|th)? (?:of )?' + prefix + '|' + prefix + '[a-z]* (\\d{1,2})\\b(?![ -]?(?:nights?|days?|stars?)))'));
            if (day) fields.day = Number(day[1] || day[2]);
        }
        const year = text.match(/(?<!£)\b20\d\d\b/);
        if (year) fields.year = Number(year[0]);
    }
    const patterns = {
        nights: /\b(\d{1,2})[ -]?(?:nights?|days?|din|raat)\b/,
        stars: /\b(\d)[ -]?(?:stars?|★)/,
        persons: /(?:\b(?:family of|group of|for)\s+(\d{1,2})\b(?![ -]?(?:night|day|star))|\b(\d{1,2})[ -]?(?:people|persons?|adults?|travellers?|pilgrims?|log|afrad)\b)/,
        maxPrice: /(?:£|gbp\s*|under |below |up to |max(?:imum)? |budget (?:of )?)(\d{2,6})\b|\b(\d{3,6})\s*(?:gbp|pounds?|tak|se kam)/,
    };
    for (const [name, pattern] of Object.entries(patterns)) {
        const match = text.match(pattern);
        if (match) fields[name] = Number(match[1] || match[2]);
    }
    if (/couple|husband and wife/.test(text)) fields.persons = 2;
    if (/family|families/.test(text)) fields.family = true;
    if (/ramadan|ramazan/.test(text)) fields.ramadan = true;
    const topic = topics.find(([, pattern]) => pattern.test(text))?.[0];
    if (topic === 'help' || topic === 'contact') return { topic, handoff: true };
    if (fields.day || fields.year || weekday || relative) return { ...fields, topic: 'dates' };
    if (Object.keys(fields).length && !['booking', 'inclusions', 'dates', 'contact', 'refunds', 'visa', 'help'].includes(topic))
        return { ...fields, topic: 'packages' };
    return { ...fields, topic: topic || 'help' };
}

const answers = {
    hello: ['Hello! Where would you like to fly from? I can look up Umrah packages by airport, month or budget.', 'Browse packages', '/umrah-packages/'],
    booking: ['Choose a package and select Enquire now for a personalised quote. Your request is free and does not reserve flights or rooms.', 'Plan my Umrah', '/get-a-quote/#quote-form'],
    contact: ['You can ask the Axxis Travels team about your plans, dates and room arrangements.', 'Contact us', '/contact-us/#contact-message'],
    about: ['Axxis Travel Ltd is registered in the UK. You can check the Companies House record on our About page.', 'About Axxis Travels', '/about-us/'],
    refunds: ['Cancellation terms depend on your written offer. Ask the team about any charges and refund deadlines before you pay.', 'Booking conditions', '/booking-conditions/'],
    flights: ['Ask for direct or connecting flight options from your preferred UK airport. Confirm baggage and flight times with your quote.', 'Ask about flights', '/flights/'],
    help: ['Our travel team can help with that question. Send an enquiry and include any travel dates you have in mind.', 'Send an enquiry', '/contact-us/#contact-message'],
};
const quote = ['Request a quote', '/umrah-by-airport/#airport-quote'];
const dateFormat = new Intl.DateTimeFormat('en-GB', { dateStyle: 'medium', timeZone: 'UTC' });

export function answer(guide, search, currentId, today = new Intl.DateTimeFormat('sv-SE', { timeZone: 'Europe/London' }).format(new Date())) {
    const { topic, ...filters } = search;
    const selectedId = filters.packageId || currentId;
    const selected = guide.offers.find(item => item.id === selectedId);
    if (topic === 'booking' && selected) {
        return { text: 'Request a personalised quote for ' + selected.title + '. The team will confirm dates and pricing.',
            link: ['Get a quote', selected.url + 'quote/#quote-form'] };
    }
    const service = guide.services[topic];
    if (service) return { text: service.intro + ' Explore ' + new Intl.ListFormat('en-GB').format(service.items) + '.', link: [service.title, service.url] };
    if (Object.hasOwn(answers, topic)) {
        const [text, title, url] = answers[topic];
        return { text, link: [title, url] };
    }
    const offers = guide.offers.filter(item => !item.departures?.length || item.departures.some(date => date >= today));
    if (topic === 'airports') {
        const places = [...new Set(offers.map(item => item.airport).filter(Boolean))];
        return { places, text: places.length ? 'Listed departures include ' + places.join(', ') + '. Ask us to confirm the exact airport.' : 'Tell us where you would like to fly from.', link: ['Browse by airport', '/umrah-by-airport/'] };
    }

    const { stars, persons, nights, maxPrice, airport, month, day, year, stopover, family, ramadan } = filters;
    const matchDate = value => {
        const [yyyy, mm, dd] = value.split('-').map(Number);
        if (filters.weekday && weekdays[new Date(value).getUTCDay()] !== filters.weekday) return false;
        if (filters.relative) {
            const days = (Date.parse(value) - Date.parse(today)) / 86400000;
            const nextMonday = 7 - (new Date(today).getUTCDay() + 6) % 7;
            if (filters.relative === 'next week' && (days < nextMonday || days >= nextMonday + 7)) return false;
            if (filters.relative === 'today' && days !== 0 || filters.relative === 'tomorrow' && days !== 1) return false;
        }
        return value >= today && (!year || year === yyyy) && (!month || month === mm) && (!day || day === dd);
    };
    const dated = topic === 'dates' || !!day || !!year || !!filters.weekday || !!filters.relative;
    const matched = offers.filter(item => {
        if (selectedId && item.id !== selectedId) return false;
        if (stars && item.hotel_stars !== stars || nights && item.nights !== nights || persons && item.party_size !== persons) return false;
        if (family && item.group !== 'family' || ramadan && item.group !== 'ramadan') return false;
        if (airport && item.airport?.toLowerCase() !== airport.toLowerCase()) return false;
        if (stopover && item.stopover?.destination.toLowerCase() !== stopover.toLowerCase()) return false;
        if (maxPrice && item.price > maxPrice) return false;
        if (dated || item.departures?.length) return item.departures?.some(matchDate);
        return !month || item.month === guide.months[month - 1];
    }).sort((a, b) => a.price - b.price);

    if (!matched.length) {
        return {
            undated: dated,
            text: dated ? 'There’s no confirmed departure date listed for that request. Share your preferred dates for an availability check.'
                : 'I couldn’t find a published offer matching all those details. Try changing one preference or request a tailored quote.',
            link: quote,
        };
    }
    const first = matched[0];
    let text = matched.length === 1 ? 'Here’s the matching itinerary.' : 'I found ' + matched.length + ' options, lowest price first.';
    if (topic === 'inclusions') {
        const common = first.included.filter(value => matched.every(item => item.included.includes(value)));
        const items = common.map(value => value.replace(/ included$/, '').toLowerCase());
        text = common.length ? (matched.length === 1 ? 'This package includes ' : 'These packages include ') + new Intl.ListFormat('en-GB').format(items) + '.'
            : 'Open Package details on each itinerary to check its inclusions.';
    }
    if (dated && topic !== 'inclusions') text = 'These departures are listed. Please confirm availability with the team.';
    const cards = matched.map(item => ({
        ...item,
        dates: (item.departures || []).filter(matchDate).map(date => dateFormat.format(new Date(date))),
    }));
    const link = matched.length === 1 ? ['Get a quote', first.url + 'quote/#quote-form'] : ['Browse packages', '/umrah-packages/'];
    return { text, cards, link };
}

// Keep catalogue facts in the published cards, including when the provider is offline.
export function detectLanguage(question, detected, previous = 'en') {
    if (/[ٹڈڑںےھگپچژ]|عمرہ|کی|سے|میں|ہے|لندن.*رات|جمعہ/.test(question)) return 'ur';
    if (/\b(salaam|salam|alaikum|muj[he]+|chahiye|chaiye|dikhao|batao|btao|hain?|kya|kitn[aeiy]|kab|aaj|kal|jumma[h]?|shamil|sast[aiye]|konsa|kaun|milay|raat|din|se|kay|liye|krna)\b/i.test(question) &&
        !/\b(que|quiero|avec|pour|para)\b/i.test(question)) return 'ur-Latn';
    if (detected) return detected;
    if (/\p{Script=Arabic}/u.test(question)) return 'ar';
    if (/^(?:\d+\s*(?:stars?|nights?|people|days?)?|£\d+)\??$/i.test(question)) return previous;
    return 'en';
}

const phrases = {
    'ur-Latn': {
        hello: 'Assalam-o-alaikum! Aap kis shehar se Umrah par jana chahte hain?',
        packages: 'Yeh packages aap ki pasand se milte hain. Tafseel ke liye package kholein.',
        dates: 'Yeh rawangi ki tareekhein listed hain. Jagah ki tasdeeq team se kar lein.',
        missing: 'In tafseelaat ke liye koi package nahi mila. Team se apni pasand ka quote lein.',
        undated: 'Is din ki rawangi confirm nahi hai. Team se apni tareekh check karwa lein.',
        inclusions: 'Har package mein kya shamil hai, uski tafseel neeche package khol kar dekhein.',
        airports: 'In shehron se rawangi ke options hain',
        booking: 'Apni tareekhein aur musafiron ki tadaad bhejein. Team aap ko quote degi. Is se booking confirm nahi hoti.',
        contact: 'Apna sawal hamari travel team ko bhejein. Woh aap ki madad karegi.',
        about: 'Axxis Travel Ltd UK mein registered hai. About page par record dekh sakte hain.',
        refunds: 'Refund aur cancellation ki sharaait aap ki written offer par depend karti hain.',
        flights: 'Apna airport aur tareekhein batayein. Team se flights aur baggage ki tafseel lein.',
        visa: 'Apna passport kis mulk ka hai aur kahan jana hai, yeh team ko batayein. Passport number na bhejein.',
        hotels: 'Hotel ke liye shehar, tareekhein aur kamron ki zaroorat batayein.',
        tours: 'Apni manzil aur tareekhein batayein. Team aap ke liye trip plan kar sakti hai.',
        help: 'Is sawal ka sahi jawab hamari travel team de sakti hai. Unhein apna sawal bhejein.',
        private: 'Chat mein phone, email, passport ya payment ki maloomat na likhein.',
        enquiry: 'Team se rabta karein', view: 'Tafseel dekhein', quote: 'Quote lein', more: 'Aur dekhein',
    },
    ur: {
        hello: 'السلام علیکم! آپ کس شہر سے عمرہ پر جانا چاہتے ہیں؟',
        packages: 'یہ پیکیج آپ کی پسند سے ملتے ہیں۔ تفصیل کے لیے پیکیج کھولیں۔',
        dates: 'یہ روانگی کی درج شدہ تاریخیں ہیں۔ دستیابی کی تصدیق ٹیم سے کر لیں۔',
        missing: 'آپ کی شرائط کے مطابق کوئی پیکیج نہیں ملا۔ ٹیم سے قیمت معلوم کریں۔',
        undated: 'اس دن کی روانگی کی تصدیق نہیں ہوئی۔ اپنی تاریخ ٹیم کو بھیجیں۔',
        inclusions: 'ہر پیکیج میں شامل سہولیات دیکھنے کے لیے نیچے اس کی تفصیل کھولیں۔',
        airports: 'ان شہروں سے روانگی کے پیکیج درج ہیں',
        booking: 'اپنی تاریخیں اور مسافروں کی تعداد بھیجیں۔ قیمت معلوم کرنے سے بکنگ پکی نہیں ہوتی۔',
        contact: 'اپنا سوال ہماری ٹریول ٹیم کو بھیجیں۔',
        about: 'کمپنی برطانیہ میں رجسٹرڈ ہے۔ تفصیل تعارفی صفحے پر دیکھیں۔',
        refunds: 'رقم کی واپسی اور منسوخی کی شرائط آپ کی تحریری پیشکش پر منحصر ہیں۔',
        flights: 'اپنے ہوائی اڈے، پرواز اور سامان کی تفصیل ٹیم سے معلوم کریں۔',
        visa: 'ٹیم کو اپنی شہریت اور منزل بتائیں۔ پاسپورٹ نمبر مت بھیجیں۔',
        hotels: 'ہوٹل کے لیے شہر، تاریخیں اور کمروں کی ضرورت بتائیں۔',
        tours: 'اپنی منزل اور تاریخیں بتائیں تاکہ ٹیم سفر کا منصوبہ بنا سکے۔',
        help: 'ہماری ٹیم اس سوال کا بہتر جواب دے سکتی ہے۔ نیچے اپنا سوال بھیجیں۔',
        private: 'چیٹ میں فون، ای میل، پاسپورٹ یا ادائیگی کی معلومات مت لکھیں۔',
        enquiry: 'ٹیم سے رابطہ کریں', view: 'تفصیل دیکھیں', quote: 'قیمت معلوم کریں', more: 'مزید دیکھیں',
    },
    ar: {
        hello: 'مرحباً! من أي مدينة ترغب في السفر للعمرة؟',
        packages: 'هذه الباقات تطابق طلبك. اختر باقة للاطلاع على التفاصيل.',
        dates: 'هذه مواعيد المغادرة المنشورة. تواصل مع الفريق لتأكيد التوفر.',
        missing: 'لم نجد باقة مطابقة. يمكنك طلب عرض خاص من الفريق.',
        undated: 'لا يوجد موعد مغادرة مؤكد لهذا اليوم. اسأل الفريق عن التوفر.',
        inclusions: 'افتح تفاصيل الباقة لمعرفة الخدمات المشمولة.',
        airports: 'تتوفر باقات من المدن التالية',
        booking: 'أرسل التواريخ وعدد المسافرين لطلب عرض سعر دون تأكيد الحجز.',
        contact: 'أرسل سؤالك إلى فريق السفر.',
        about: 'الشركة مسجلة في المملكة المتحدة. يمكنك مراجعة السجل عبر صفحة من نحن.',
        refunds: 'تعتمد شروط الإلغاء واسترداد المبلغ على عرضك المكتوب.',
        flights: 'اسأل الفريق عن الرحلات والأمتعة من مطار المغادرة المفضل لديك.',
        visa: 'أخبر الفريق بجنسيتك ووجهتك دون إرسال رقم جواز السفر.',
        hotels: 'حدد المدينة والتواريخ وعدد الغرف المطلوبة.',
        tours: 'حدد الوجهة والتواريخ ليتمكن الفريق من مساعدتك في التخطيط.',
        help: 'يمكن لفريق السفر الإجابة عن هذا السؤال. أرسل استفسارك أدناه.',
        private: 'تجنب مشاركة بيانات الاتصال أو جواز السفر أو الدفع في المحادثة.',
        enquiry: 'تواصل مع الفريق', view: 'عرض التفاصيل', quote: 'اطلب عرض سعر', more: 'عرض المزيد',
    },
};

export function localise(result, topic, lang, translation) {
    if (lang === 'en') return result;
    const words = phrases[lang] || translation;
    if (!words) return result;
    const [label, path] = result.link;
    const missing = ['packages', 'dates', 'inclusions'].includes(topic) && !result.cards;
    const key = missing ? (result.undated ? 'undated' : 'missing') : topic;
    let text = words[key] || words.intro;
    if (!text) return result;
    if (topic === 'airports' && result.places?.length) text += ' — ' + result.places.join(', ');
    const action = path.startsWith('/contact-us/') ? words.enquiry : path.includes('quote') ? words.quote : words.view;
    return { ...result, lang, text, moreLabel: words.more, link: [action || label, path] };
}
