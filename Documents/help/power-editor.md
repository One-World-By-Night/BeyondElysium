# Powers

The editor for a tiered-power section of a character's sheet - leveled catalogs like Disciplines, Gifts, Arts, and Spheres, where each held power has a numbered level or, past the numbered ladder, an Elder-and-above pick.

## Who can use this

Anyone editing a character sees this inside the Edit view - a player editing their own character, or a Storyteller editing any character in the chronicle. If you can only view the character, every power here shows as a plain read-only list with no Add, stepper, or Remove control. See [Character Editor](character-editor.md) for who can open the Edit view at all.

## How to get there

My Chronicle → Edit view, inside any section built as a leveled power list (Disciplines, Gifts, Arts, and similar, depending on the chronicle's own template).

## The screen

- **Add power…** - a searchable dropdown of every power in this section's catalog you don't already hold. Typing filters the list; where this section allows a custom entry, typing a name that isn't in the list adds it, starting at level 1. **For Blood Magic**, choosing a power doesn't add it right away - a **Paradigm** dropdown appears next to it, listing every paradigm this section offers (the power's own real teachers first), and **Add** stays disabled until you pick one.
- **Add an Elder-and-above power…** - a second dropdown, shown only once you hold some level of at least one family with picks past the numbered ladder. Always a real catalog pick - never a typed custom entry. Blood Magic gates this the same way as Add power - a paradigm before it's actually added.
- **The price beside each power.** As a player editing a character you've already saved, both dropdowns show each option's cost at the right of its row, the way a trait's Name dropdown does (see [Trait Editor](trait-editor.md)): a power at its first level, an Elder pick at its own level. Blood Magic shows none, since a paradigm comes first. A Storyteller, and anyone making a new character, sees names alone.
- **Reorder** - on Blood Magic, and on any other powers section your chronicle has set to let players choose their own order. Puts your held powers in whatever order you like instead of the usual catalog order - see [Your Own Order](player-order.md).
- Each held power, one row:
  - Its name, and either a **List each level** / **Use stepper** toggle plus one of:
    - **Stepper** (the default) - **−** and **+** buttons around the current level.
    - **Checklist** - one box per rung on this section's ladder, each labeled with that rung's
      real named power (for example, Celerity's "Alacrity," "Swiftness," and so on). Checking a box raises the level to that rung; unchecking one lowers it to just below that rung.
    The ladder is the same length for every power in a section - five rungs for Disciplines,
    Arcanoi, Arts, Spheres and Realms alike - so the stepper stops at the same place whichever
    power you are on.
  - **Level choices** - where the book gives a level more than one power, a list under the row for each such level you hold says which of them you hold there, for example **Level 1** on Protean: Eyes of the Beast, Dolphin's Unsight, Phocidaean Webbing or Interred in the Earth. It opens on the level's own power. Choosing another costs nothing.
  - **Tradition** - a free-text field with suggestions, for the power's own tradition or source.
    A Blood Magic power added before this section asked for one up front shows the placeholder
    "Choose paradigm" until you set one - never forced, since a Storyteller's review is what
    actually checks it.
  - **Remove** / **Undo** - marks the power for removal, or brings it back.
  - An Elder-and-above pick shows its family and power name together (for example, "Celerity:
    Precision") with no stepper or checklist - only Remove/Undo, since it's a single named pick,
    not a rated level. Where an imported power's own name is all the catalog has, it shows once
    rather than twice.
- **Your Elder-and-above picks sit in their own list below the rated powers**, grouped under a heading per rank - Elder, Master, Ascended, Methuselah. A rank you hold nothing at simply isn't shown. There is deliberately **no count and no progress bar**: holding two Master powers and no Elder ones is perfectly legal, and nothing here treats a rank as something to fill.

On a narrow screen, Tradition and Remove/Undo move behind a **Details** button that opens them in a small panel; the stepper or checklist stays on the row itself.

## Common tasks

### Add a new power

1. Open the section and use **Add power…**.
2. Choose a name from the list (or type one, where allowed). **For Blood Magic**, pick a **Paradigm** and click **Add** - it stays disabled until you do.
3. It's added at level 1. Raise it with the stepper, or switch to **List each level** and check the rungs you hold.

### Raise or lower a power's level

1. Find the power's row.
2. Use its **−** / **+** stepper, or switch to **List each level** and check or uncheck a rung.

### Choose which power you hold at a level

1. Find the power's row. A level that offers more than one power has its own list under the row, named **Level 1**, **Level 2** and so on.
2. Pick the power you hold at that level. Picking the level's own power again puts it back as it was.
3. The change goes into the cart at no cost, like any other.

### Add an Elder-and-above pick

1. Hold some level of the family it belongs to.
2. Use **Add an Elder-and-above power…** and choose the pick. **For Blood Magic**, pick a **Paradigm** and click **Add**.

### Set a power's tradition

1. Find the power's row (or tap **Details** on a narrow screen).
2. Type into **Tradition** - suggestions appear as you type.

### Remove a power

1. Find the power's row (or tap **Details** on a narrow screen).
2. Click **Remove**.
3. To bring it back before you submit, click **Undo**.

## Things to know

- **Numbered powers add up.** Buying a fresh power at level 3 costs levels 1, 2, and 3 together, not level 3 alone - reflected in whatever cost the Edit view's cart shows, not here.
- **List each level / Use stepper is one choice for your whole sheet**, remembered on this device - switching it on any power switches every power, on every sheet you open here, and it stays that way next time.
- **A custom name always needs review.** Typing a name that isn't in the catalog only saves where this section allows it, and even then it always goes to a Storyteller for approval, no matter how your chronicle has auto-approval configured. Elder-and-above picks are never custom - only real catalog entries.
- **An Elder-and-above pick is additive**, not a replacement - you keep your family's numbered level, and can hold several distinct Elder-and-above picks in it at once.
- **A Blood Magic power is told apart by its path and its tradition.** Two rows can carry the same path in different traditions (Path of Blood under Thaumaturgy (Camarilla) and under Thaumaturgy (Anarch)), and Remove, a level change or a respelled tradition reaches the row you used it on, not the other. A tradition typed in another spelling ("Dur-An-Ki", "Sadhanna") is stored in the spelling the catalog uses. A row that already carries a tradition the catalog does not list (an old import's "Thaumaturgy" or "Koldunic Sorcery") keeps it while you change its level; only a tradition you newly choose has to be one the catalog lists. If a change would leave the sheet holding the same path under the same tradition twice, it is refused with "is already on this sheet" - remove the other entry instead.
- **A Storyteller is told when a sheet holds a path twice.** A path held under two spellings of one tradition shows a notice at the top of the sheet and the editor; the editor can remove the extra row.
- **A paradigm is required to add a new Blood Magic power, but never to keep one.** A power added before this section asked for a paradigm up front just shows "Choose paradigm" on its row - a nudge, not a lock. A Storyteller reviewing the change is the actual check either way.
- **Any paradigm this section offers works for any power in it.** A path's own catalog-listed teachers are only listed first for convenience - picking a different real paradigm from the list is allowed and correctly reviewed.
- **A level holds one power at a time.** Choosing another power at a level swaps it for the one you held there; you never hold two at one level, and the level costs what it always did. A character that already holds the level keeps the power it holds today until it picks another.
- **A choice follows the level.** If the level drops below the one you chose at, the choice is dropped with it.
- **Where your chronicle asks a Storyteller to approve a swap, changing a choice waits for approval too.** See [Approval Rules](approval-rules.md).
- **Removing marks, it doesn't delete** - nothing leaves the sheet until you submit changes from the Edit view.
- **Every level display matches the sheet and a signed PDF exactly.**

## Troubleshooting

- **I don't see Add power… or a stepper.** You're viewing a character you can't edit - see [Character Editor](character-editor.md).
- **I don't see a Level list under a power.** You hold no level of that power at which the book offers a choice, or the level you hold it at has only its own power.
- **I don't see Add an Elder-and-above power….** You don't yet hold any level in a family that has picks past the numbered ladder.
- **A name I typed says it isn't in the catalog.** Check the spelling. If it's genuinely new, this section may not accept custom entries at all - ask a Storyteller.
- **The stepper won't go higher.** You're at the top of this section's ladder - an Elder-and-above pick, if the family has any, is a separate control below the list.
- **A power of mine shows a number higher than the ladder goes.** Some characters migrated in with a single total covering the whole ladder *plus* powers above it - "Celerity 9" meaning nine Celerity powers, not a ninth rung. Those keep their number and are left alone. The stepper steps such a holding **down one at a time** rather than snapping it back to the top of the ladder, so nothing is quietly dropped.
- **Switching List each level / Use stepper changed every other power too.** That's expected - it's one setting for your whole sheet, not per power.

## Related

- [Character Editor](character-editor.md)
- [Trait Lists](trait-editor.md)
- [Your Own Order](player-order.md)
- [Resource Pools & Identity Fields](pools-identity-editor.md)
- [Character Sheet](character-sheet.md)
- [How Approval Works](approval-flow.md)
- [Player Guide](../player-guide.md#2-editing-your-sheet)
- [Storyteller Guide](../st-guide.md#3-making-characters)
