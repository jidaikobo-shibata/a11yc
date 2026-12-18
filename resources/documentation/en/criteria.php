<?php

return [
    '1-3-4' => [
        'summary' => 'Let users view and operate content in either portrait or landscape. A particular orientation may be required when it is essential.',
        'doc' => 'Switch the device display between portrait and landscape and check that menus and forms still work in both orientations. Someone who mounts a device on a wheelchair may be unable to rotate it. Assess any claimed exception against the activity itself, such as a screen that simulates a piano keyboard.',
    ],
    '1-3-5' => [
        'summary' => 'Make the purpose of fields that collect information about the user programmatically determinable when WCAG defines the purpose and the technology supports identifying it.',
        'doc' => 'In an HTML form, use autocomplete="family-name" for a family-name field or autocomplete="email" for the user\'s email address. This lets browsers and assistive technologies identify what the field is for. Keep the visible label as well.',
    ],
    '1-3-6' => [
        'summary' => 'Use markup that lets software identify the purpose of controls, icons and regions.',
        'doc' => 'For example, mark a main navigation area with a nav element and use search semantics for a search region. Identifiable purposes can help personalization tools substitute familiar controls or icons.',
    ],
    '1-4-10' => [
        'summary' => 'Keep information and functionality available without scrolling in two directions at a width of 320 CSS px for vertically scrolling content, or a height of 256 CSS px for horizontally scrolling content. Parts that need a two-dimensional layout for use or meaning are exempt.',
        'doc' => 'For a vertically scrolling page, start with a 1280 CSS px viewport, zoom to 400% and check that text wraps and controls remain usable without horizontal scrolling. A comparison table that needs its two-dimensional layout can scroll within its own region while the surrounding text reflows.',
    ],
    '1-4-11' => [
        'summary' => 'Provide at least 3:1 contrast against adjacent colors for visual cues needed to identify controls and their states or to understand a graphic.',
        'doc' => 'If a border is the only cue that identifies an input field, measure it against the surrounding color. Check meaningful marks and chart lines as well. Exceptions cover inactive controls, controls whose browser-determined appearance the author leaves unchanged, and graphic details whose particular appearance is essential to the information.',
    ],
    '1-4-12' => [
        'summary' => 'Where markup supports these properties, keep content and functions intact when line height is set to 1.5 times the font size, space after paragraphs to 2 times, letter spacing to 0.12 times and word spacing to 0.16 times.',
        'doc' => 'Apply all four spacing values together without changing any other style. Look for clipped text, overlaps and controls that become unusable. Test only the spacing properties used by the language and script, such as omitting word spacing for Japanese where it is unused.',
    ],
    '1-4-13' => [
        'summary' => 'Additional content triggered by hover or keyboard focus must be dismissible where required, allow the pointer to move over it when hover triggers it, and remain visible long enough to use.',
        'doc' => 'Let users dismiss a custom tooltip, for example with Escape, without moving pointer or focus. If hover opens it, users can move onto it. Keep it open until the trigger is removed, it is dismissed, or the information expires. Dismissal is optional for an input error or when the new content neither obscures nor replaces other content. Unmodified browser-controlled presentations are exempt.',
    ],
    '2-1-4' => [
        'summary' => 'For shortcuts made only of printable characters, let users turn them off or remap them to include a non-printable key, or make them active only when the relevant control has focus.',
        'doc' => 'A shortcut that saves when the user presses S may be triggered accidentally by dictation. Let the user disable it or change it to a combination that includes a key such as Ctrl.',
    ],
    '2-4-11' => [
        'summary' => 'When a control receives keyboard focus, author-created content must leave at least part of the control visible.',
        'doc' => 'Tab through the page and check that sticky headers or bottom banners do not completely cover focused links or buttons. Content the user opens may cover the focused control. Check whether the user can bring that same control into view without advancing focus. If the user can press Escape to close the overlapping content or use the keyboard to scroll the control into view, it is treated as visible in that situation.',
    ],
    '2-4-12' => [
        'summary' => 'When a control receives keyboard focus, keep every part of it visible above or clear of author-created content.',
        'doc' => 'Tab through the page and check whether a sticky header or banner covers even an edge of a focused control. For example, reserve space for the sticky header when scrolling a control into view.',
    ],
    '2-4-13' => [
        'summary' => 'When the keyboard focus indicator is visible, the area that changes by at least 3:1 in contrast must be at least as large as a 2 CSS px thick perimeter around the unfocused component or subcomponent.',
        'doc' => 'Compare the same pixels before and after a custom focus ring appears and measure the area that meets 3:1. Exceptions cover indicators that the browser determines and the author cannot adjust, or where the author changes neither the indicator nor its background color.',
    ],
    '2-5-1' => [
        'summary' => 'For functions that depend on multipoint or path-based gestures, offer a way to operate them with one pointer and no required path. An essential gesture is exempt.',
        'doc' => 'Add zoom buttons to a map that supports pinch-to-zoom. For an image gallery that supports swiping, provide Previous and Next buttons that work with a click or tap.',
    ],
    '2-5-2' => [
        'summary' => 'For single-pointer functions, avoid execution on press, complete on release with a way to abort or undo, or reverse the effect of pressing on release. Completing on press is allowed when essential.',
        'doc' => 'A conventional button activates when the user presses and releases on it. Moving away before release lets the user cancel. Check that the same kind of cancellation is possible with touch.',
    ],
    '2-5-3' => [
        'summary' => 'For a control with a visible label containing text or an image of text, include that text in its accessible name.',
        'doc' => 'If a button visibly says Search, its accessible name should contain Search. If extra context is useful, begin with the visible label, such as “Search this site,” so voice-control users can speak the wording they see. This requirement also applies to links with visible text labels.',
    ],
    '2-5-4' => [
        'summary' => 'Offer controls for functions activated by device or user motion, and let users disable the response to motion.',
        'doc' => 'For shake-to-undo, provide an Undo button and a setting to disable shaking. Exceptions cover operation through an accessibility-supported interface and cases where the motion is essential and removing it would invalidate the activity.',
    ],
    '2-5-5' => [
        'summary' => 'Make pointer targets at least 44 CSS px wide and 44 CSS px high, subject to the criterion’s exceptions.',
        'doc' => 'A small icon can sit inside a larger clickable area. Exceptions cover an equivalent target of at least 44 by 44 CSS px on the same page, targets in a sentence or block of text, browser-determined sizes the author leaves unchanged, and presentations essential to the information.',
    ],
    '2-5-6' => [
        'summary' => 'Let users switch among input methods available on their device. Restrictions are permitted when essential, required for security, or needed to honor user settings.',
        'doc' => 'On a touchscreen laptop, start with a tap and then continue with the keyboard or mouse. Avoid locking the interface to whichever input the user tried first.',
    ],
    '2-5-7' => [
        'summary' => 'Provide a single-pointer alternative without dragging for functions that use dragging. Exceptions apply where dragging is essential or the function is browser-controlled and unchanged by the author.',
        'doc' => 'For a sortable list, offer Move up and Move down buttons that work with clicks or taps. Check that the entire task can be completed with a pointer without dragging, in addition to checking keyboard operation.',
    ],
    '2-5-8' => [
        'summary' => 'Make pointer targets at least 24 CSS px wide and 24 CSS px high unless an exception applies, such as sufficient spacing around an undersized target.',
        'doc' => 'Place a circle 24 CSS px in diameter at the center of each undersized target’s bounding box. Check that it intersects neither another target nor another undersized target’s circle. Other exceptions cover an equivalent compliant control on the same page, inline or line-height constraints, unmodified browser sizing, and essential or legally required presentations.',
    ],
    '3-2-6' => [
        'summary' => 'When contact details, human contact, self-help or automated contact options recur across a set of pages, keep them in the same order relative to other content unless the user initiates the change.',
        'doc' => 'If each page links to support, put that link in a consistent place in the reading order, such as the common footer. Check its order relative to surrounding content as the page is read.',
    ],
    '3-3-7' => [
        'summary' => 'Within the same process, auto-fill information that users already entered or were given, or make it available to select. Exceptions apply when re-entry is essential, needed for security, or the information is no longer valid.',
        'doc' => 'If a checkout asks for a billing address after collecting a shipping address, let the user select “Same as shipping address.” This saves a trip back to copy information already entered.',
    ],
    '3-3-8' => [
        'summary' => 'At each authentication step that requires a cognitive test, offer a test-free alternative or a mechanism that helps users complete the test. Recognizing objects or identifying non-text content the user supplied are also permitted at this level.',
        'doc' => 'Allow paste and password manager entry in password fields. Check each step, including verification codes or other additional verification, for an available way to complete it.',
    ],
    '3-3-9' => [
        'summary' => 'At each authentication step that requires a cognitive test, offer either a test-free alternative or a mechanism that helps users complete the test. Object recognition and identification of user-provided non-text content do not qualify on their own at this level.',
        'doc' => 'If authentication asks users to select objects in images, provide another authentication method or a mechanism that helps them complete the test. Include subsequent multi-factor steps in the review.',
    ],
    '4-1-3' => [
        'summary' => 'Mark up status messages with roles or properties so assistive technology can present them without moving focus.',
        'doc' => 'For example, put “12 results found” in a region with role="status" and check that it is announced while focus stays in the search field. The criterion covers notifications such as result counts or progress updates.',
    ],
];
