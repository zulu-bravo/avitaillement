-- RedefineTables
PRAGMA defer_foreign_keys=ON;
PRAGMA foreign_keys=OFF;
CREATE TABLE "new_Meal" (
    "id" TEXT NOT NULL PRIMARY KEY,
    "tripId" TEXT NOT NULL,
    "day" DATETIME NOT NULL,
    "type" TEXT NOT NULL,
    "name" TEXT NOT NULL,
    "notes" TEXT,
    "cookId" TEXT,
    CONSTRAINT "Meal_tripId_fkey" FOREIGN KEY ("tripId") REFERENCES "Trip" ("id") ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT "Meal_cookId_fkey" FOREIGN KEY ("cookId") REFERENCES "Participant" ("id") ON DELETE SET NULL ON UPDATE CASCADE
);
INSERT INTO "new_Meal" ("day", "id", "name", "notes", "tripId", "type") SELECT "day", "id", "name", "notes", "tripId", "type" FROM "Meal";
DROP TABLE "Meal";
ALTER TABLE "new_Meal" RENAME TO "Meal";
CREATE INDEX "Meal_tripId_day_idx" ON "Meal"("tripId", "day");
CREATE INDEX "Meal_cookId_idx" ON "Meal"("cookId");
PRAGMA foreign_keys=ON;
PRAGMA defer_foreign_keys=OFF;
