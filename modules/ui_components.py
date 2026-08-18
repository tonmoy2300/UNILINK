"""
UI Components for UniLink.
Custom Tkinter widgets used throughout the app.
"""

import tkinter as tk
from tkinter import ttk

# PIL is optional – profile photos need it; app works without it
try:
    from PIL import Image, ImageTk, ImageDraw
    PIL_AVAILABLE = True
except ImportError:
    PIL_AVAILABLE = False


class RoundedButton(tk.Canvas):
    """A custom button with rounded corners."""

    def __init__(self, parent, text="", command=None, width=120, height=40,
                 bg_color="#4F46E5", fg_color="white", font=("Helvetica", 11, "bold"),
                 radius=18, **kwargs):
        parent_bg = self._get_bg(parent)
        super().__init__(parent, width=width, height=height,
                         bg=parent_bg, highlightthickness=0, **kwargs)
        self.command = command
        self.bg_color = bg_color
        self.fg_color = fg_color
        self.text = text
        self.radius = min(radius, height // 2, width // 2)
        self._font = font
        self._draw()
        self.bind("<Button-1>", self._click)
        self.bind("<Enter>", lambda e: self._draw(hover=True))
        self.bind("<Leave>", lambda e: self._draw(hover=False))

    def _get_bg(self, widget):
        try:
            return widget.cget("bg")
        except Exception:
            return "#F9FAFB"

    def _draw(self, hover=False):
        self.delete("all")
        w = int(self.cget("width"))
        h = int(self.cget("height"))
        r = self.radius
        color = self._darken(self.bg_color) if hover else self.bg_color
        # Draw rounded rect via overlapping shapes
        self.create_arc(0, 0, r*2, r*2, start=90, extent=90, fill=color, outline=color)
        self.create_arc(w-r*2, 0, w, r*2, start=0, extent=90, fill=color, outline=color)
        self.create_arc(0, h-r*2, r*2, h, start=180, extent=90, fill=color, outline=color)
        self.create_arc(w-r*2, h-r*2, w, h, start=270, extent=90, fill=color, outline=color)
        self.create_rectangle(r, 0, w-r, h, fill=color, outline=color)
        self.create_rectangle(0, r, w, h-r, fill=color, outline=color)
        self.create_text(w//2, h//2, text=self.text, fill=self.fg_color, font=self._font)
        self.config(cursor="hand2")

    def _darken(self, hex_color, f=0.82):
        h = hex_color.lstrip('#')
        r, g, b = int(h[0:2],16), int(h[2:4],16), int(h[4:6],16)
        return f"#{int(r*f):02x}{int(g*f):02x}{int(b*f):02x}"

    def _click(self, event=None):
        if self.command:
            self.command()


class InterestTag(tk.Frame):
    """Toggleable interest tag."""

    def __init__(self, parent, text, command=None, **kwargs):
        super().__init__(parent, bg=self._get_bg(parent), **kwargs)
        self.text = text
        self.command = command
        self.selected = False
        self.btn = tk.Label(self, text=text, font=("Helvetica", 10),
                            bg="#F3F4F6", fg="#374151", padx=14, pady=7,
                            relief="flat", cursor="hand2")
        self.btn.pack()
        self.btn.bind("<Button-1>", self._toggle)
        self.btn.bind("<Enter>", lambda e: self.btn.config(bg="#E5E7EB") if not self.selected else None)
        self.btn.bind("<Leave>", lambda e: self._refresh())

    def _get_bg(self, w):
        try: return w.cget("bg")
        except: return "#F9FAFB"

    def _toggle(self, e=None):
        self.selected = not self.selected
        self._refresh()
        if self.command:
            self.command(self.text, self.selected)

    def _refresh(self):
        self.btn.config(
            bg="#4F46E5" if self.selected else "#F3F4F6",
            fg="white" if self.selected else "#374151"
        )

    def set_selected(self, v):
        self.selected = v
        self._refresh()

    def is_selected(self):
        return self.selected


class BloodGroupButton(tk.Frame):
    """Circular blood group selection button."""

    def __init__(self, parent, text, variable, **kwargs):
        super().__init__(parent, bg=self._get_bg(parent), **kwargs)
        self.text = text
        self.variable = variable
        self.canvas = tk.Canvas(self, width=52, height=52,
                                bg=self._get_bg(parent), highlightthickness=0)
        self.canvas.pack()
        self._draw()
        self.canvas.bind("<Button-1>", self._click)
        variable.trace_add("write", lambda *a: self._draw())

    def _get_bg(self, w):
        try: return w.cget("bg")
        except: return "#F9FAFB"

    def _draw(self):
        self.canvas.delete("all")
        sel = self.variable.get() == self.text
        bg = "#4F46E5" if sel else "white"
        fg = "white" if sel else "#374151"
        br = "#4F46E5" if sel else "#D1D5DB"
        self.canvas.create_oval(2, 2, 50, 50, fill=bg, outline=br, width=2)
        self.canvas.create_text(26, 26, text=self.text, fill=fg,
                                font=("Helvetica", 11, "bold"))
        self.canvas.config(cursor="hand2")

    def _click(self, e=None):
        self.variable.set(self.text)


class ModernEntry(tk.Frame):
    """Entry with optional label and placeholder."""

    def __init__(self, parent, label="", placeholder="", show="", **kwargs):
        parent_bg = self._get_bg(parent)
        super().__init__(parent, bg=parent_bg, **kwargs)
        self.placeholder = placeholder
        self._show = show
        self._ph_color = "#9CA3AF"
        self._fg_color = "#1F2937"

        if label:
            tk.Label(self, text=label, font=("Helvetica", 10, "bold"),
                     fg="#374151", bg=parent_bg).pack(anchor=tk.W, pady=(0, 4))

        frame = tk.Frame(self, bg="#D1D5DB", padx=1, pady=1)
        frame.pack(fill=tk.X)
        self.entry = tk.Entry(frame, font=("Helvetica", 11),
                              fg=self._ph_color, bg="white", relief=tk.FLAT,
                              show=show if show and not placeholder else "")
        self.entry.pack(fill=tk.X, ipady=8, padx=1, pady=1)

        if placeholder:
            self.entry.insert(0, placeholder)
            self.entry.bind("<FocusIn>", self._focus_in)
            self.entry.bind("<FocusOut>", self._focus_out)

    def _get_bg(self, w):
        try: return w.cget("bg")
        except: return "white"

    def _focus_in(self, e):
        if self.entry.get() == self.placeholder:
            self.entry.delete(0, tk.END)
            self.entry.config(fg=self._fg_color)
            if self._show:
                self.entry.config(show=self._show)

    def _focus_out(self, e):
        if not self.entry.get():
            self.entry.config(fg=self._ph_color, show="")
            self.entry.insert(0, self.placeholder)

    def get(self):
        v = self.entry.get()
        return "" if v == self.placeholder else v

    def set(self, value):
        self.entry.delete(0, tk.END)
        self.entry.insert(0, value)
        self.entry.config(fg=self._fg_color)
        if self._show:
            self.entry.config(show=self._show)

    def clear(self):
        self.entry.delete(0, tk.END)
        if self.placeholder:
            self.entry.config(fg=self._ph_color, show="")
            self.entry.insert(0, self.placeholder)


class NavigationButton(tk.Frame):
    """Sidebar navigation button with icon and text."""

    def __init__(self, parent, text, icon="", command=None, **kwargs):
        super().__init__(parent, bg="#1F2937", cursor="hand2", **kwargs)
        self.command = command
        self.selected = False
        self._sel_bg = "#374151"
        self._unsel_bg = "#1F2937"
        self._sel_fg = "white"
        self._unsel_fg = "#9CA3AF"

        self.icon_lbl = tk.Label(self, text=icon, font=("Helvetica", 14),
                                 bg=self._unsel_bg, fg=self._unsel_fg, width=3)
        self.icon_lbl.pack(side=tk.LEFT, padx=(14, 4), pady=12)

        self.text_lbl = tk.Label(self, text=text, font=("Helvetica", 11),
                                 bg=self._unsel_bg, fg=self._unsel_fg)
        self.text_lbl.pack(side=tk.LEFT, padx=4, pady=12)

        for w in (self, self.icon_lbl, self.text_lbl):
            w.bind("<Button-1>", self._click)
            w.bind("<Enter>", self._hover)
            w.bind("<Leave>", self._leave)

    def _click(self, e=None):
        if self.command:
            self.command()

    def _hover(self, e=None):
        if not self.selected:
            self._set_bg(self._sel_bg)

    def _leave(self, e=None):
        self._set_bg(self._sel_bg if self.selected else self._unsel_bg)

    def _set_bg(self, bg):
        self.config(bg=bg)
        self.icon_lbl.config(bg=bg)
        self.text_lbl.config(bg=bg)

    def set_selected(self, sel):
        self.selected = sel
        bg = self._sel_bg if sel else self._unsel_bg
        fg = self._sel_fg if sel else self._unsel_fg
        self._set_bg(bg)
        self.icon_lbl.config(fg=fg)
        self.text_lbl.config(fg=fg)


class ProfilePhotoWidget(tk.Frame):
    """Displays and allows changing a circular profile photo."""

    def __init__(self, parent, size=120, command=None, **kwargs):
        parent_bg = self._get_bg(parent)
        super().__init__(parent, bg=parent_bg, **kwargs)
        self.size = size
        self.command = command
        self.image_path = None
        self._photo = None

        self.canvas = tk.Canvas(self, width=size, height=size + 28,
                                bg=parent_bg, highlightthickness=0)
        self.canvas.pack()
        self._draw_default()
        self.canvas.create_text(size // 2, size + 18, text="Click to change photo",
                                fill="#6B7280", font=("Helvetica", 9))
        self.canvas.bind("<Button-1>", lambda e: self.command() if self.command else None)
        self.canvas.config(cursor="hand2")

    def _get_bg(self, w):
        try: return w.cget("bg")
        except: return "#F9FAFB"

    def _draw_default(self):
        s = self.size
        self.canvas.delete("photo")
        self.canvas.create_oval(4, 4, s - 4, s - 4,
                                fill="#E5E7EB", outline="#D1D5DB", width=2, tags="photo")
        self.canvas.create_text(s // 2, s // 2, text="👤",
                                font=("Helvetica", int(s * 0.28)), tags="photo")

    def set_image(self, path):
        if not path:
            self._draw_default()
            return
        if not PIL_AVAILABLE:
            self._draw_default()
            return
        try:
            s = self.size - 8
            img = Image.open(path).resize((s, s), Image.Resampling.LANCZOS)
            mask = Image.new("L", (s, s), 0)
            from PIL import ImageDraw as ID
            ID.Draw(mask).ellipse((0, 0, s, s), fill=255)
            out = Image.new("RGBA", (s, s), (0, 0, 0, 0))
            out.paste(img.convert("RGBA"), (0, 0))
            out.putalpha(mask)
            self._photo = ImageTk.PhotoImage(out)
            self.canvas.delete("photo")
            self.canvas.create_image(self.size // 2, self.size // 2,
                                     image=self._photo, tags="photo")
            self.image_path = path
        except Exception as e:
            print(f"[ProfilePhoto] {e}")
            self._draw_default()

    def get_image_path(self):
        return self.image_path
