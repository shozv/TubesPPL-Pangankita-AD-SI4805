{{-- Menu Notifikasi penjual. $link, $isActive, $unreadNavCount berasal dari nav.blade.php. --}}
                <a href="{{ route('notifications.index') }}" @if ($isActive('notifikasi*')) aria-current="page" @endif class="{{ $link }}">
                    <span>Notifikasi</span>
                    @if ($unreadNavCount > 0)
                        <span class="chip chip-kritis-padat angka" aria-label="{{ $unreadNavCount }} belum dibaca">{{ $unreadNavCount }}</span>
                    @endif
                </a>
