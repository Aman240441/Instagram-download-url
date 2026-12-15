import './bootstrap';
import {
    createIcons,
    CloudDownload,
    ChevronDown,
    Moon,
    Sun,
    Menu,
    Camera,
    Play,
    Bookmark,
    Globe,
    Hash,
    Music2,
    Video,
    AudioLines,
    MessageCircle,
    Link,
    X,
    ClipboardPaste,
    ArrowDownToLine,
    Sparkles,
    Music,
    Layers,
    ShieldCheck,
    Film,
    Image,
    FileSearch,
    Zap,
    Lock,
    Plus,
    RefreshCw,
    Trash2,
    Crop,
    RotateCw,
    FlipHorizontal,
    SlidersHorizontal,
    Sparkle,
    Undo2,
    Redo2,
    ZoomIn,
    ZoomOut,
    Maximize2,
    Scan,
    ArrowLeftRight,
    ArrowRight,
    ArrowDown,
    Download,
    Monitor,
    Minimize2,
    Palette,
    Copyright,
    Info,
    Type,
    LayoutGrid,
    Pencil,
} from 'lucide';
import { initDownloaderApp, initToolConverter } from './mediagrab';
import { initImageStudio } from './image-studio';
import { initPdfStudio } from './pdf-studio';

document.addEventListener('DOMContentLoaded', () => {
    createIcons({
        icons: {
            CloudDownload,
            ChevronDown,
            Moon,
            Sun,
            Menu,
            Camera,
            Play,
            Bookmark,
            Globe,
            Hash,
            Music2,
            Video,
            AudioLines,
            MessageCircle,
            Link,
            X,
            ClipboardPaste,
            ArrowDownToLine,
            Sparkles,
            Music,
            Layers,
            ShieldCheck,
            Film,
            Image,
            FileSearch,
            Zap,
            Lock,
            Plus,
            RefreshCw,
            Trash2,
            Crop,
            RotateCw,
            FlipHorizontal,
            SlidersHorizontal,
            Sparkle,
            Undo2,
            Redo2,
            ZoomIn,
            ZoomOut,
            Maximize2,
            Scan,
            ArrowLeftRight,
            ArrowRight,
            ArrowDown,
            Download,
            Monitor,
            Minimize2,
            Palette,
            Copyright,
            Info,
            Type,
            LayoutGrid,
            Pencil,
        },
    });

    const themeToggle = document.getElementById('mg-theme-toggle');
    themeToggle?.addEventListener('click', () => {
        const isDark = document.documentElement.classList.toggle('dark');
        localStorage.setItem('mg_theme', isDark ? 'dark' : 'light');
    });

    const mobileBtn = document.getElementById('mg-mobile-menu-btn');
    const mobileMenu = document.getElementById('mg-mobile-menu');
    mobileBtn?.addEventListener('click', () => {
        mobileMenu?.classList.toggle('hidden');
    });

    initDownloaderApp();
    initToolConverter();
    initImageStudio();
    initPdfStudio();
});
