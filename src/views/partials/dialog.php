<dialog id="confirm-dialog" class="dialog" aria-labelledby="confirm-title" aria-describedby="confirm-body">
    <form method="dialog" class="dialog-inner">
        <p class="chip-label">Confirm</p>
        <h2 id="confirm-title" class="dialog-title">Are you sure?</h2>
        <p id="confirm-body" class="dialog-body">This action cannot be undone.</p>
        <div class="dialog-actions">
            <button type="submit" class="btn btn-secondary" value="cancel">Keep it</button>
            <button type="submit" class="btn btn-danger" value="confirm" id="confirm-accept">Delete</button>
        </div>
    </form>
</dialog>
