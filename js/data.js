/* ============================================================
   REED. — shared manga data (mock content for prototype)
   ============================================================ */

const MANGA = [
  {
    id: "orv",
    title: "ORV",
    full: "Omniscient Reader's Viewpoint",
    gradient: "linear-gradient(160deg,#5b6472,#2a2f3a 70%)",
    genres: ["FANTASY","COMEDY","OTHERWORLD","REINCARNATION"],
    author: "Author1",
    artist: "Artist1",
    released: "27 November 2025",
    status: "Ongoing",
    rating: "5.0",
    synopsis: "Lorem ipsum dolor sit amet consectetur adipiscing elit. Quisque faucibus ex sapien vitae pellentesque sem placerat. In id cursus mi pretium tellus duis convallis. Quisque faucibus ex sapien vitae pellentesque sem placerat. In id cursus mi pretium tellus duis convallis.",
    latestChapter: 12,
    lastRead: 12
  },
  {
    id: "watf",
    title: "WATF",
    full: "When A Tyrant Falls",
    gradient: "linear-gradient(160deg,#7a1414,#1c0505 75%)",
    genres: ["FANTASY","COMEDY","OTHERWORLD","REINCARNATION"],
    author: "Author1",
    artist: "Artist1",
    released: "27 November 2025",
    status: "Ongoing",
    rating: "5.0",
    synopsis: "Lorem ipsum dolor sit amet consectetur adipiscing elit. Quisque faucibus ex sapien vitae pellentesque sem placerat. In id cursus mi pretium tellus duis convallis. Quisque faucibus ex sapien vitae pellentesque sem placerat. In id cursus mi pretium tellus duis convallis.",
    latestChapter: 12,
    lastRead: 12
  },
  {
    id: "nm",
    title: "NM",
    full: "Night's Marionette",
    gradient: "linear-gradient(160deg,#4a2160,#170a24 75%)",
    genres: ["FANTASY","COMEDY","OTHERWORLD","REINCARNATION"],
    author: "Author1",
    artist: "Artist1",
    released: "27 November 2025",
    status: "Ongoing",
    rating: "5.0",
    synopsis: "Lorem ipsum dolor sit amet consectetur adipiscing elit. Quisque faucibus ex sapien vitae pellentesque sem placerat. In id cursus mi pretium tellus duis convallis. Quisque faucibus ex sapien vitae pellentesque sem placerat. In id cursus mi pretium tellus duis convallis.",
    latestChapter: 12,
    lastRead: 12
  },
  {
    id: "lksm",
    title: "LKSM",
    full: "Last Knight of the Sunken Moon",
    gradient: "linear-gradient(160deg,#3a3f4e,#101319 75%)",
    genres: ["FANTASY","COMEDY","OTHERWORLD","REINCARNATION"],
    author: "Author1",
    artist: "Artist1",
    released: "27 November 2025",
    status: "Ongoing",
    rating: "5.0",
    synopsis: "Lorem ipsum dolor sit amet consectetur adipiscing elit. Quisque faucibus ex sapien vitae pellentesque sem placerat. In id cursus mi pretium tellus duis convallis. Quisque faucibus ex sapien vitae pellentesque sem placerat. In id cursus mi pretium tellus duis convallis.",
    latestChapter: 12,
    lastRead: 12
  },
  {
    id: "tged",
    title: "TGED",
    full: "The Grin Eats Dread",
    gradient: "linear-gradient(160deg,#a44a1c,#3a1408 75%)",
    genres: ["FANTASY","COMEDY","OTHERWORLD","REINCARNATION"],
    author: "Author1",
    artist: "Artist1",
    released: "27 November 2025",
    status: "Ongoing",
    rating: "5.0",
    synopsis: "Lorem ipsum dolor sit amet consectetur adipiscing elit. Quisque faucibus ex sapien vitae pellentesque sem placerat. In id cursus mi pretium tellus duis convallis. Quisque faucibus ex sapien vitae pregium tellus duis convallis.",
    latestChapter: 12,
    lastRead: 12
  },
  {
    id: "skn",
    title: "SKN",
    full: "Shokunin",
    gradient: "linear-gradient(160deg,#e9eaee,#26282e 75%)",
    genres: ["FANTASY","COMEDY","OTHERWORLD","REINCARNATION"],
    author: "Author1",
    artist: "Artist1",
    released: "27 November 2025",
    status: "Ongoing",
    rating: "5.0",
    synopsis: "Lorem ipsum dolor sit amet consectetur adipiscing elit. Quisque faucibus ex sapien vitae pellentesque sem placerat. In id cursus mi pretium tellus duis convallis. Quisque faucibus ex sapien vitae pellentesque sem placerat. In id cursus mi pretium tellus duis convallis.",
    latestChapter: 12,
    lastRead: 12
  }
];

// Extra trending-only titles (sidebar) with no dedicated page
const TREND_EXTRA = [
  { id:"opm",   title:"OPM",    gradient:"linear-gradient(160deg,#3a4a5e,#12181f 75%)" },
  { id:"sl",    title:"SL",     gradient:"linear-gradient(160deg,#232838,#0c0e14 75%)" },
  { id:"boruto",title:"BORUTO", gradient:"linear-gradient(160deg,#c47a2c,#3a220a 75%)" },
  { id:"csm",   title:"CSM",    gradient:"linear-gradient(160deg,#5e1c1c,#170707 75%)" }
];

const TRENDING = [
  MANGA[4], MANGA[3], MANGA[2], MANGA[0], MANGA[1], MANGA[5],
  TREND_EXTRA[0], TREND_EXTRA[1], TREND_EXTRA[2], TREND_EXTRA[3]
];

const GENRES = ["FANTASY","COMEDY","OTHERWORLD","REINCARNATION"];

function getManga(id){ return MANGA.find(m => m.id === id); }
