package models

import (
	"context"
	"fmt"
	"log"
	"time"

	"ygbook/config"

	"github.com/go-redis/redis/v8"
	"gorm.io/driver/mysql"
	"gorm.io/gorm"
	"gorm.io/gorm/schema"
)

var (
	DB          *gorm.DB
	RedisClient *redis.Client
	Ctx         = context.Background()
)

type Article struct {
	ID          uint32 `gorm:"primaryKey;column:id;autoIncrement"`
	Title       string `gorm:"column:title;size:150;not null"`
	Pinyin      string `gorm:"column:pinyin;size:50"`
	Author      string `gorm:"column:author;size:50"`
	URL         string `gorm:"column:url;size:255;not null"`
	Info        string `gorm:"column:info;size:500"`
	Thumb       string `gorm:"column:thumb;size:255"`
	PostTime    uint32 `gorm:"column:posttime;default:0"`
	UpdateTime  uint32 `gorm:"column:updatetime;default:0"`
	Cate        string `gorm:"column:cate;size:50"`
	PID         string `gorm:"column:pid;size:20;not null"`
	Tags        string `gorm:"column:tags;size:255"`
	LastChapter string `gorm:"column:lastchapter;size:255"`
	LastCID     uint32 `gorm:"column:lastcid;default:0"`
	Full        int8   `gorm:"column:full;default:0"`
	Update      int8   `gorm:"column:update;default:0"`
	Push        int8   `gorm:"column:push;default:0"`
	Original    int8   `gorm:"column:original;default:0"`
}

type ArticleViews struct {
	AID        uint32 `gorm:"primaryKey;column:aid"`
	WeekViews  uint32 `gorm:"column:weekviews;default:0"`
	MonthViews uint32 `gorm:"column:monthviews;default:0"`
	Views      uint32 `gorm:"column:views;default:0"`
	WeekKey    uint16 `gorm:"column:weekkey;default:0"`
	MonthKey   uint16 `gorm:"column:monthkey;default:0"`
}

type SearchLog struct {
	ID         uint32 `gorm:"primaryKey;column:id;autoIncrement"`
	SearchWord string `gorm:"column:searchword;size:50"`
	Num        uint32 `gorm:"column:num;default:1"`
	HasResult  int8   `gorm:"column:hasresult;default:0"`
	DateLine   uint32 `gorm:"column:dateline;default:0"`
}

type SettingMeta struct {
	ID        uint32 `gorm:"primaryKey;column:id;autoIncrement"`
	MetaKey   string `gorm:"column:meta_key;size:20;not null"`
	MetaValue string `gorm:"column:meta_value;size:255;not null"`
}

// Custom table name hooks for GORM prefix
func (Article) TableName() string {
	return config.GlobalConfig.Database.Prefix + "articles"
}

func (ArticleViews) TableName() string {
	return config.GlobalConfig.Database.Prefix + "article_views"
}

func (SearchLog) TableName() string {
	return config.GlobalConfig.Database.Prefix + "searchlog"
}

func (SettingMeta) TableName() string {
	return config.GlobalConfig.Database.Prefix + "settingmeta"
}

func InitDB() {
	dbConf := config.GlobalConfig.Database
	dsn := fmt.Sprintf("%s:%s@tcp(%s:%s)/%s?charset=utf8mb4&parseTime=True&loc=Local",
		dbConf.User, dbConf.Password, dbConf.Host, dbConf.Port, dbConf.Name)

	var err error
	DB, err = gorm.Open(mysql.Open(dsn), &gorm.Config{
		NamingStrategy: schema.NamingStrategy{
			TablePrefix:   dbConf.Prefix,
			SingularTable: true,
		},
	})
	if err != nil {
		log.Fatalf("MySQL connection failed: %v", err)
	}

	sqlDB, err := DB.DB()
	if err == nil {
		sqlDB.SetMaxIdleConns(10)
		sqlDB.SetMaxOpenConns(100)
		sqlDB.SetConnMaxLifetime(time.Hour)
	}

	redisConf := config.GlobalConfig.Redis
	if redisConf.Enable {
		RedisClient = redis.NewClient(&redis.Options{
			Addr:     fmt.Sprintf("%s:%s", redisConf.Host, redisConf.Port),
			Password: redisConf.Password,
			DB:       0,
		})
		_, err = RedisClient.Ping(Ctx).Result()
		if err != nil {
			log.Printf("Warning: Redis client ping failed: %v. Falling back to memory/file caching.", err)
		}
	}
}
