package main

import (
	"context"
	"fmt"
	"log"
	"net/http"
	"strconv"
	"time"

	"ygbook/config"
	"ygbook/models"
	"ygbook/scraper"

	"github.com/gin-gonic/gin"
)

func main() {
	// 1. Initialize DB and Cache
	models.InitDB()
	log.Println("Database and Cache initialized.")

	// 2. Setup Gin Router
	router := gin.Default()

	// 3. Register Routes
	router.GET("/", handleHomepage)
	router.GET("/book/:id", handleBookDetails)
	router.GET("/chapter/:id/:cid", handleChapterContent)
	router.GET("/search", handleSearch)

	// 4. Start Server
	port := "8080"
	log.Printf("YGBOOK Go web server started on port %s", port)
	if err := router.Run(":" + port); err != nil {
		log.Fatalf("Server startup failed: %v", err)
	}
}

func handleHomepage(c *gin.Context) {
	var articles []models.Article
	result := models.DB.Order("id desc").Limit(20).Find(&articles)
	if result.Error != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": result.Error.Error()})
		return
	}
	c.JSON(http.StatusOK, gin.H{
		"message":  "Welcome to YGBOOK Go aggregated site!",
		"novels":   articles,
		"system":   "Go Version 1.0",
		"rendered": time.Now().Format(time.RFC3339),
	})
}

func handleBookDetails(c *gin.Context) {
	idStr := c.Param("id")
	id, err := strconv.ParseUint(idStr, 10, 32)
	if err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Invalid book ID"})
		return
	}

	var article models.Article
	result := models.DB.First(&article, uint32(id))
	if result.Error != nil {
		c.JSON(http.StatusNotFound, gin.H{"error": "Book not found"})
		return
	}

	c.JSON(http.StatusOK, gin.H{
		"book": article,
	})
}

func handleChapterContent(c *gin.Context) {
	bookIDStr := c.Param("id")
	chapterCIDStr := c.Param("cid")

	bookID, err := strconv.ParseUint(bookIDStr, 10, 32)
	chapterCID, err2 := strconv.ParseUint(chapterCIDStr, 10, 32)
	if err != nil || err2 != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Invalid book or chapter ID"})
		return
	}

	var article models.Article
	result := models.DB.First(&article, uint32(bookID))
	if result.Error != nil {
		c.JSON(http.StatusNotFound, gin.H{"error": "Book not found"})
		return
	}

	// 1. Try reading from Cache (Redis)
	cacheKey := fmt.Sprintf("chapter:%d:%d", bookID, chapterCID)
	var content string
	var cacheHit bool

	if config.GlobalConfig.Redis.Enable && models.RedisClient != nil {
		val, err := models.RedisClient.Get(context.Background(), cacheKey).Result()
		if err == nil {
			content = val
			cacheHit = true
		}
	}

	// 2. Cache Miss: Run Scraper
	if !cacheHit {
		// Mock source URL builder for demo purposes
		targetURL := fmt.Sprintf("%s/chapter/%d/%d.html", article.URL, bookID, chapterCID)
		log.Printf("Cache miss. Scraping source URL: %s", targetURL)

		scrapedContent, err := scraper.FetchAndValidate(targetURL)
		if err != nil {
			c.JSON(http.StatusServiceUnavailable, gin.H{
				"error":   "Failed to fetch valid chapter content.",
				"details": err.Error(),
			})
			return
		}

		content = scrapedContent

		// Write to Redis Cache (expires in 24 hours)
		if config.GlobalConfig.Redis.Enable && models.RedisClient != nil {
			models.RedisClient.Set(context.Background(), cacheKey, content, 24*time.Hour)
		}
	}

	c.JSON(http.StatusOK, gin.H{
		"book_title": article.Title,
		"chapter_id": chapterCID,
		"content":    content,
		"cached":     cacheHit,
	})
}

func handleSearch(c *gin.Context) {
	query := c.Query("q")
	if query == "" {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Empty search query"})
		return
	}

	// Record Search Log
	logEntry := models.SearchLog{
		SearchWord: query,
		DateLine:   uint32(time.Now().Unix()),
		Num:        1,
	}
	models.DB.Create(&logEntry)

	// Safe parameterised query by GORM
	var articles []models.Article
	models.DB.Where("title LIKE ? OR author LIKE ?", "%"+query+"%", "%"+query+"%").Limit(50).Find(&articles)

	c.JSON(http.StatusOK, gin.H{
		"query":   query,
		"results": articles,
	})
}
