CREATE TABLE Trip (
    id        TEXT PRIMARY KEY,
    slug      TEXT NOT NULL UNIQUE,
    name      TEXT NOT NULL,
    startDate TEXT NOT NULL,
    endDate   TEXT NOT NULL,
    notes     TEXT,
    createdAt TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE Participant (
    id     TEXT PRIMARY KEY,
    tripId TEXT NOT NULL REFERENCES Trip(id) ON DELETE CASCADE,
    name   TEXT NOT NULL,
    diet   TEXT
);
CREATE INDEX idx_participant_trip ON Participant(tripId);

CREATE TABLE Attendance (
    id            TEXT PRIMARY KEY,
    participantId TEXT NOT NULL REFERENCES Participant(id) ON DELETE CASCADE,
    day           TEXT NOT NULL,
    UNIQUE (participantId, day)
);

CREATE TABLE Meal (
    id     TEXT PRIMARY KEY,
    tripId TEXT NOT NULL REFERENCES Trip(id) ON DELETE CASCADE,
    day    TEXT NOT NULL,
    type   TEXT NOT NULL,
    name   TEXT NOT NULL,
    notes  TEXT,
    cookId TEXT REFERENCES Participant(id) ON DELETE SET NULL
);
CREATE INDEX idx_meal_trip_day ON Meal(tripId, day);
CREATE INDEX idx_meal_cook ON Meal(cookId);

CREATE TABLE MealItem (
    id           TEXT PRIMARY KEY,
    mealId       TEXT NOT NULL REFERENCES Meal(id) ON DELETE CASCADE,
    ingredient   TEXT NOT NULL,
    qtyPerPerson REAL NOT NULL,
    unit         TEXT NOT NULL,
    aisle        TEXT NOT NULL
);
CREATE INDEX idx_mealitem_meal ON MealItem(mealId);

CREATE TABLE Category (
    id     TEXT PRIMARY KEY,
    tripId TEXT NOT NULL REFERENCES Trip(id) ON DELETE CASCADE,
    name   TEXT NOT NULL,
    icon   TEXT
);
CREATE INDEX idx_category_trip ON Category(tripId);

CREATE TABLE CategoryItem (
    id           TEXT PRIMARY KEY,
    categoryId   TEXT NOT NULL REFERENCES Category(id) ON DELETE CASCADE,
    ingredient   TEXT NOT NULL,
    qtyPerPerson REAL,
    qtyTotal     REAL,
    unit         TEXT NOT NULL,
    aisle        TEXT NOT NULL
);
CREATE INDEX idx_categoryitem_cat ON CategoryItem(categoryId);

CREATE TABLE Vote (
    id             TEXT PRIMARY KEY,
    participantId  TEXT NOT NULL REFERENCES Participant(id) ON DELETE CASCADE,
    mealId         TEXT REFERENCES Meal(id) ON DELETE CASCADE,
    categoryItemId TEXT REFERENCES CategoryItem(id) ON DELETE CASCADE,
    value          INTEGER NOT NULL
);
CREATE UNIQUE INDEX uniq_vote_meal ON Vote(participantId, mealId)
    WHERE mealId IS NOT NULL;
CREATE UNIQUE INDEX uniq_vote_cat  ON Vote(participantId, categoryItemId)
    WHERE categoryItemId IS NOT NULL;

CREATE TABLE Purchased (
    tripId TEXT NOT NULL REFERENCES Trip(id) ON DELETE CASCADE,
    itemKey TEXT NOT NULL,
    purchasedAt TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (tripId, itemKey)
);
