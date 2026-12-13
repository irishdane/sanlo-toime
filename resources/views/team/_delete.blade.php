<form method="POST" action="{{ route('scholars.destroy', $scholar) }}"
      onsubmit="return confirm('Permanently delete {{ e(addslashes($scholar->name)) }}? Their account, every DTR day and scanned photo will be erased. This cannot be undone. (Archive keeps everything instead.)')">
    @csrf @method('DELETE')
    <button class="btn {{ $small ?? false ? 'btn-sm' : '' }} btn-white border text-danger"><i class="bi bi-trash me-1"></i>Delete</button>
</form>
