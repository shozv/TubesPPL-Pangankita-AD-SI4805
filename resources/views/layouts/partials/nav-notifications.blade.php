{{-- Menu Notifikasi penjual dan pembeli (PBI-03). $link, $isActive, $unreadNavCount berasal dari nav.blade.php. --}}
                <a href="{{ route('notifications.index') }}" @class([$link, 'active' => $isActive('notifikasi*')]) @if ($isActive('notifikasi*')) aria-current="page" @endif>
                    <span>Notifikasi</span>
                    @if ($unreadNavCount > 0)
                        <span class="status-chip bg-rose-600 text-white" aria-label="{{ $unreadNavCount }} belum dibaca">{{ $unreadNavCount }}</span>
                    @endif
                </a>
