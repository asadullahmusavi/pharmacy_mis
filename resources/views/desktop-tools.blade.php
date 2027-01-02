<dialog id="desktop-display" aria-labelledby="desktop-display-title" aria-describedby="desktop-display-note">
    <div class="row"><h2 id="desktop-display-title">Workspace display</h2><button type="button" class="quiet" data-close aria-label="Close display settings"><x-icon name="x"/></button></div>
    <p id="desktop-display-note">Choose the spacing that suits your desktop. Text, records and permissions stay the same.</p>
    <fieldset class="density-options"><legend>Desktop density</legend>
        <label class="density-choice"><input type="radio" name="desktop-density" value="comfortable" checked><span><b>Comfortable</b><small>More room between controls. Recommended for everyday use.</small></span></label>
        <label class="density-choice"><input type="radio" name="desktop-density" value="compact"><span><b>Compact</b><small>More rows on wide desktops. Touch layouts keep comfortable spacing.</small></span></label>
    </fieldset>
    <p id="density-status" class="helper" role="status">Only this visual preference is saved on this browser. Use Ctrl + + or Ctrl + − for browser zoom.</p>
    <div class="dialog-actions"><button type="button" class="secondary" id="reset-density">Reset display</button><button type="button" data-close>Done</button></div>
</dialog>
<dialog id="desktop-help" aria-labelledby="desktop-help-title">
    <div class="row"><h2 id="desktop-help-title">Keyboard & workspace help</h2><button type="button" class="quiet" data-close aria-label="Close keyboard help"><x-icon name="x"/></button></div>
    <dl class="shortcut-list">
        <div><dt>Find a drug or workspace page</dt><dd><kbd>Ctrl / ⌘ K</kbd></dd></div>
        @if(auth()->user()->allows('sales.create'))<div><dt>Open sales / focus the sales search</dt><dd><kbd>F2</kbd></dd></div>@endif
        <div><dt>Move between controls</dt><dd><kbd>Tab</kbd> <kbd>Shift Tab</kbd></dd></div>
        <div><dt>Explore search results</dt><dd><kbd>↑</kbd> <kbd>↓</kbd></dd></div>
        <div><dt>Open the focused link / toggle a menu group</dt><dd><kbd>Enter</kbd></dd></div>
        <div><dt>Close a dialog or mobile menu</dt><dd><kbd>Esc</kbd></dd></div>
    </dl>
    <p class="desktop-help-note">Sales and stock changes still require their existing review and confirmation. A shortcut never confirms a payment or deletes a record.</p>
    <p class="helper">F2 will not leave another form while you are editing it. Expand a sidebar group to see its available pages. Scanner input belongs in the sales search field.</p>
    <div class="dialog-actions"><button type="button" data-close>Got it</button></div>
</dialog>
